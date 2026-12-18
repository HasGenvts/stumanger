<?php

namespace App\Services;

use App\Models\AcademicWarning;
use App\Models\Enrollment;
use App\Models\Semester;
use App\Models\User;
use App\Support\Audit;
use App\Support\GradePoint;

/**
 * 学业预警：挂科学分、GPA 偏低、毕业学分缺口三类，扫描后落库并推消息。
 */
class WarningService
{
    public const FAILED_CREDIT_LINE = 6.0;   // 一学期挂满 6 学分预警
    public const GPA_LINE = 1.5;             // 学期 GPA 低于 1.5 预警（4.0 制）
    public const GAP_LINE = 20.0;            // 离毕业要求还差 20 学分预警

    public function __construct(private readonly GraduationService $graduation = new GraduationService) {}

    /** @return array{created:int, students:int} */
    public function scan(Semester $semester): array
    {
        $students = User::whereHas('role', fn ($q) => $q->where('slug', 'student'))
            ->where('enrollment_status', User::STATUS_ACTIVE)
            ->get();

        $created = 0;
        $touched = 0;

        foreach ($students as $student) {
            $rows = Enrollment::query()
                ->where('student_id', $student->id)
                ->where('status', Enrollment::STATUS_ENROLLED)
                ->where('score_status', Enrollment::SCORE_PUBLISHED)
                ->whereNotNull('total_score')
                ->whereHas('offering', fn ($q) => $q->where('semester_id', $semester->id))
                ->with('course')
                ->get();

            if ($rows->isEmpty()) {
                continue;
            }

            $made = false;
            $failedCredits = $rows->filter(fn ($e) => ! GradePoint::passed($e->total_score))
                ->sum(fn ($e) => (float) ($e->course?->credit ?? 0));
            $gpa = GradePoint::gpa($rows->map(fn ($e) => [
                'credit' => (float) ($e->course?->credit ?? 0),
                'score' => (float) $e->total_score,
            ]));

            if ($failedCredits >= self::FAILED_CREDIT_LINE) {
                $made = $this->raise($student, $semester, 'failed_credits', 'serious',
                    '本学期挂科 ' . rtrim(rtrim(number_format($failedCredits, 1), '0'), '.') . ' 学分，请尽快联系辅导员') || $made;
            }

            if ($gpa !== null && $gpa < self::GPA_LINE) {
                $made = $this->raise($student, $semester, 'gpa_low', 'normal',
                    '本学期 GPA ' . $gpa . '，低于 ' . self::GPA_LINE . ' 预警线') || $made;
            }

            $progress = $this->graduation->progress($student);
            $gap = $progress['total_required'] - $progress['total_earned'];
            if ($progress['program'] && $gap >= self::GAP_LINE) {
                $made = $this->raise($student, $semester, 'credit_gap', 'normal',
                    '离毕业要求还差 ' . round($gap, 1) . ' 学分') || $made;
            }

            if ($made) {
                $touched++;
            }
        }

        $created = AcademicWarning::whereNull('resolved_at')->count();

        return ['created' => $created, 'students' => $touched];
    }

    private function raise(User $student, Semester $semester, string $type, string $level, string $message): bool
    {
        $exists = AcademicWarning::where('user_id', $student->id)
            ->where('semester_id', $semester->id)
            ->where('type', $type)
            ->whereNull('resolved_at')
            ->exists();

        if ($exists) {
            return false;
        }

        $warning = AcademicWarning::create([
            'user_id' => $student->id,
            'semester_id' => $semester->id,
            'type' => $type,
            'level' => $level,
            'message' => $message,
        ]);

        (new Notifier)->warning($warning);
        Audit::record('warning.created', $warning, '学业预警：' . $student->name . ' / ' . $message);

        return true;
    }

    public function resolve(AcademicWarning $warning): void
    {
        $warning->forceFill(['resolved_at' => now()])->save();
        Audit::record('warning.resolved', $warning, '解除学业预警：' . $warning->user?->name);
    }
}
