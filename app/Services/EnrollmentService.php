<?php

namespace App\Services;

use App\Exceptions\EnrollmentBlocked;
use App\Models\Course;
use App\Models\CourseOffering;
use App\Models\Enrollment;
use App\Models\EnrollmentRound;
use App\Models\Semester;
use App\Models\User;
use App\Models\Waitlist;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;

/**
 * 选课规则统一收口：
 * 轮次（预选/正选/补退选）→ 学分上限 → 先修课 → 时间冲突 → 名额 → 候补 / 抽签。
 */
class EnrollmentService
{
    public const DEFAULT_CREDIT_CAP = 25.0;

    public function openRound(?Semester $semester): ?EnrollmentRound
    {
        return EnrollmentRound::openFor($semester);
    }

    public function creditCap(User $student, ?Semester $semester): float
    {
        $round = $this->openRound($semester);

        return (float) ($round?->credit_cap ?? self::DEFAULT_CREDIT_CAP);
    }

    public function creditsUsed(User $student, ?Semester $semester): float
    {
        return (float) Enrollment::query()
            ->active()
            ->where('student_id', $student->id)
            ->when($semester, fn ($q) => $q->whereHas('offering', fn ($o) => $o->where('semester_id', $semester->id)))
            ->with('course')
            ->get()
            ->sum(fn (Enrollment $e) => (float) ($e->course?->credit ?? 0));
    }

    /**
     * 先修课检查：未修或成绩低于要求都不能选。
     *
     * @return array<int, string> 失败原因，空数组表示通过
     */
    public function prerequisiteFailures(User $student, Course $course): array
    {
        $failures = [];

        foreach ($course->prerequisiteMap() as $courseId => $meta) {
            $best = Enrollment::query()
                ->where('student_id', $student->id)
                ->where('course_id', $courseId)
                ->whereNotNull('total_score')
                ->max('total_score');

            if ($best === null) {
                $failures[] = '缺少先修课「' . $meta['name'] . '」的成绩';
            } elseif ((float) $best < (float) $meta['min_score']) {
                $failures[] = '先修课「' . $meta['name'] . '」成绩 ' . $best . '，未达到 ' . $meta['min_score'] . ' 分';
            }
        }

        return $failures;
    }

    /**
     * 选课入口（带轮次与学分上限）。名额满时不报错，而是进候补队列。
     *
     * @return array{status:string, enrollment?:Enrollment, waitlist?:Waitlist, message:string}
     */
    public function enroll(User $student, CourseOffering $offering, string $source = 'manual'): array
    {
        $semester = $offering->semester;
        $round = $this->openRound($semester);

        if (! $student->canStudy()) {
            throw new EnrollmentBlocked('当前学籍状态为「' . $student->enrollmentStatusLabel() . '」，不能选课');
        }

        if ($semester?->isArchived()) {
            throw new EnrollmentBlocked('该学期已归档，不能再选课');
        }

        // 状态与选课窗口先卡死；名额满不拦，交给候补逻辑
        if ($offering->status !== CourseOffering::STATUS_PUBLISHED) {
            throw new EnrollmentBlocked('「' . $offering->course->name . '」' . (CourseOffering::STATUS_LABELS[$offering->status] ?? '未开放选课'));
        }

        if ($offering->enroll_start && now()->lt($offering->enroll_start)) {
            throw new EnrollmentBlocked('「' . $offering->course->name . '」选课未开始');
        }

        if ($offering->enroll_end && now()->gt($offering->enroll_end)) {
            throw new EnrollmentBlocked('「' . $offering->course->name . '」选课已截止');
        }

        // 时间冲突：同一学期里和已选课程撞节次就不让选
        foreach (Enrollment::active()
            ->where('student_id', $student->id)
            ->whereHas('offering', fn ($q) => $q->where('semester_id', $semester?->id))
            ->with('offering.course')
            ->get() as $other) {
            if ($other->offering_id === $offering->id || ! $other->offering) {
                continue;
            }

            if (\App\Support\ScheduleParser::conflicts($offering->schedule, $other->offering->schedule)) {
                throw new EnrollmentBlocked(sprintf(
                    '「%s」的上课时间与已选的「%s」（%s）冲突',
                    $offering->course->name,
                    $other->offering->course->name,
                    $other->offering->schedule,
                ));
            }
        }

        if (($failures = $this->prerequisiteFailures($student, $offering->course)) !== []) {
            throw new EnrollmentBlocked('「' . $offering->course->name . '」' . $failures[0]);
        }

        $cap = $this->creditCap($student, $semester);
        $used = $this->creditsUsed($student, $semester);
        $credit = (float) ($offering->course?->credit ?? 0);

        if ($used + $credit > $cap) {
            throw new EnrollmentBlocked(sprintf(
                '超出本学期选课学分上限：已选 %s 学分，上限 %s 学分',
                rtrim(rtrim(number_format($used, 1), '0'), '.'),
                rtrim(rtrim(number_format($cap, 1), '0'), '.'),
            ));
        }

        $existing = Enrollment::where('offering_id', $offering->id)
            ->where('student_id', $student->id)
            ->first();

        if ($existing && ! $existing->isWithdrawn()) {
            throw new EnrollmentBlocked('你已经选过「' . $offering->course->name . '」了');
        }

        if ($offering->remainingSeats() === 0) {
            return $this->joinWaitlist($student, $offering);
        }

        return DB::transaction(function () use ($student, $offering, $existing, $round, $source) {
            // 抢课并发兜底：事务内再查一次，重复提交不会产生两条有效选课
            $fresh = Enrollment::where('offering_id', $offering->id)
                ->where('student_id', $student->id)
                ->where('status', Enrollment::STATUS_ENROLLED)
                ->first();

            if ($fresh) {
                return ['status' => 'enrolled', 'enrollment' => $fresh, 'message' => '你已经选上「' . $offering->course->name . '」了'];
            }

            if ($offering->remainingSeats() === 0) {
                return $this->joinWaitlist($student, $offering);
            }

            $existing = $existing ?? Enrollment::where('offering_id', $offering->id)
                ->where('student_id', $student->id)
                ->first();

            if ($existing) {
                $existing->forceFill([
                    'status' => Enrollment::STATUS_ENROLLED,
                    'withdrawn_at' => null,
                    'withdraw_reason' => null,
                    'withdrawn_by' => null,
                    'round_id' => $round?->id,
                    'source' => $source,
                ])->save();
                $enrollment = $existing;
            } else {
                $enrollment = Enrollment::create([
                    'course_id' => $offering->course_id,
                    'offering_id' => $offering->id,
                    'student_id' => $student->id,
                    'round_id' => $round?->id,
                    'source' => $source,
                ]);
            }

            Audit::record('enrollment.enrolled', $enrollment, '选课：' . $offering->course->name, [
                'round' => $round?->name,
            ], $student);

            return [
                'status' => 'enrolled',
                'enrollment' => $enrollment,
                'message' => '已选上「' . $offering->course->name . '」',
            ];
        });
    }

    /** 名额已满：进候补队列，退选时按顺序递补 */
    public function joinWaitlist(User $student, CourseOffering $offering): array
    {
        $row = Waitlist::firstOrCreate(
            ['offering_id' => $offering->id, 'student_id' => $student->id],
            ['status' => Waitlist::STATUS_WAITING],
        );

        if ($row->status === Waitlist::STATUS_PROMOTED) {
            return ['status' => 'enrolled', 'message' => '你已被递补进「' . $offering->course->name . '」'];
        }

        $position = Waitlist::where('offering_id', $offering->id)
            ->where('status', Waitlist::STATUS_WAITING)
            ->where('id', '<=', $row->id)
            ->count();

        $row->forceFill(['status' => Waitlist::STATUS_WAITING])->save();

        return [
            'status' => 'waitlisted',
            'waitlist' => $row,
            'message' => '「' . $offering->course->name . '」已满，已加入候补，当前第 ' . $position . ' 位',
        ];
    }

    /** 有人退选后递补队首 */
    public function promoteNext(CourseOffering $offering): ?Enrollment
    {
        if ($offering->remainingSeats() === 0) {
            return null;
        }

        $next = Waitlist::where('offering_id', $offering->id)
            ->where('status', Waitlist::STATUS_WAITING)
            ->orderBy('id')
            ->first();

        if (! $next) {
            return null;
        }

        return DB::transaction(function () use ($next, $offering) {
            $student = $next->student;
            $enrollment = Enrollment::create([
                'course_id' => $offering->course_id,
                'offering_id' => $offering->id,
                'student_id' => $student->id,
                'source' => 'waitlist',
            ]);

            $next->forceFill(['status' => Waitlist::STATUS_PROMOTED, 'promoted_at' => now()])->save();

            (new Notifier)->send($student, 'enrollment.promoted', '候补递补成功',
                '你候补的「' . $offering->course->name . '」已有名额，系统已自动为你选上。');

            Audit::record('enrollment.promoted', $enrollment, '候补递补：' . $offering->course->name);

            return $enrollment;
        });
    }

    /**
     * 志愿抽签：预选阶段对超额课程按「高年级优先 + 随机号」录取，落选进候补。
     *
     * @return array{drawn:int, admitted:int, waitlisted:int}
     */
    public function runLottery(EnrollmentRound $round): array
    {
        $offerings = CourseOffering::where('semester_id', $round->semester_id)
            ->whereNotNull('capacity')
            ->with('course')
            ->get();

        mt_srand(crc32('lottery-' . $round->id . '-' . $round->starts_at?->timestamp));
        $drawn = 0;
        $admitted = 0;
        $waitlisted = 0;

        foreach ($offerings as $offering) {
            $demand = Waitlist::where('offering_id', $offering->id)
                ->where('status', Waitlist::STATUS_WAITING)
                ->with('student')
                ->get()
                // 高年级优先（入学年份小的先），同年级按进入候补的先后
                ->sortBy(fn ($row) => [($row->student?->grade_year ?? 9999), $row->id]);

            if ($demand->isEmpty()) {
                continue;
            }

            $drawn += $demand->count();
            $seats = $offering->remainingSeats() ?? $demand->count();

            foreach ($demand as $row) {
                if ($seats > 0) {
                    Enrollment::firstOrCreate(
                        ['offering_id' => $offering->id, 'student_id' => $row->student_id],
                        [
                            'course_id' => $offering->course_id,
                            'round_id' => $round->id,
                            'source' => 'lottery',
                        ],
                    );
                    $row->forceFill(['status' => Waitlist::STATUS_PROMOTED, 'promoted_at' => now()])->save();
                    $seats--;
                    $admitted++;
                } else {
                    $waitlisted++;
                }
            }
        }

        Audit::record('enrollment.lottery', $round, '选课抽签：' . $round->name, compact('drawn', 'admitted', 'waitlisted'));

        return compact('drawn', 'admitted', 'waitlisted');
    }
}
