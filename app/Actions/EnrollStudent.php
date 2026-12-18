<?php

namespace App\Actions;

use App\Models\CourseOffering;
use App\Models\Enrollment;
use App\Models\User;
use App\Support\Audit;
use App\Support\ScheduleParser;
use DomainException;

/**
 * 学生选课：窗口 / 名额 / 时间冲突 / 重复选课 四道检查都在这里，
 * 控制器只负责把异常转成提示。
 */
class EnrollStudent
{
    public function handle(User $student, CourseOffering $offering): Enrollment
    {
        if ($offering->semester?->isArchived()) {
            throw new DomainException('该学期已归档，不能再选课');
        }

        if (($reason = $offering->enrollBlockReason()) !== null) {
            throw new DomainException('「' . $offering->course->name . '」' . $reason);
        }

        $existing = Enrollment::where('offering_id', $offering->id)
            ->where('student_id', $student->id)
            ->first();

        if ($existing && ! $existing->isWithdrawn()) {
            throw new DomainException('你已经选过「' . $offering->course->name . '」了');
        }

        $this->assertNoConflict($student, $offering);

        if ($existing) {
            $existing->restoreEnrollment();
            Audit::record('enrollment.restored', $existing, '重新选课：' . $offering->course->name, [], $student);

            return $existing;
        }

        $enrollment = Enrollment::create([
            'course_id' => $offering->course_id,
            'offering_id' => $offering->id,
            'student_id' => $student->id,
            'attempt_type' => $this->nextAttemptType($student, $offering),
        ]);

        Audit::record('enrollment.enrolled', $enrollment, '选课：' . $offering->course->name, [], $student);

        return $enrollment;
    }

    /** 同一学期里排课时间重叠就不能选 */
    private function assertNoConflict(User $student, CourseOffering $offering): void
    {
        $slots = ScheduleParser::slots($offering->schedule);

        if ($slots === []) {
            return;
        }

        $others = Enrollment::active()
            ->where('student_id', $student->id)
            ->whereHas('offering', fn ($q) => $q->where('semester_id', $offering->semester_id))
            ->with('offering.course')
            ->get();

        foreach ($others as $other) {
            if (! $other->offering || $other->offering_id === $offering->id) {
                continue;
            }

            if (ScheduleParser::conflicts($offering->schedule, $other->offering->schedule)) {
                throw new DomainException(sprintf(
                    '「%s」的上课时间与已选的「%s」（%s）冲突',
                    $offering->course->name,
                    $other->offering->course->name,
                    $other->offering->schedule,
                ));
            }
        }
    }

    /** 之前修过（有成绩）就算重修 */
    private function nextAttemptType(User $student, CourseOffering $offering): string
    {
        $attempts = Enrollment::where('student_id', $student->id)
            ->where('course_id', $offering->course_id)
            ->count();

        return $attempts > 0 ? Enrollment::ATTEMPT_RETAKE : Enrollment::ATTEMPT_NORMAL;
    }
}
