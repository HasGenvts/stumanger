<?php

namespace App\Actions;

use App\Models\Enrollment;
use App\Models\User;
use App\Support\Audit;
use DomainException;

/**
 * 退选：学生自助退选与教务代退共用一套逻辑，区别在权限与留痕。
 */
class WithdrawEnrollment
{
    /** 学生自助退选 */
    public function byStudent(Enrollment $enrollment, User $student): void
    {
        if ($enrollment->student_id !== $student->id) {
            throw new DomainException('只能退选自己的课');
        }

        if ($enrollment->isWithdrawn()) {
            throw new DomainException('这条记录已经是退选状态');
        }

        $offering = $enrollment->offering;

        if ($offering?->semester?->isArchived()) {
            throw new DomainException('学期已归档，不能再退选');
        }

        if ($offering && ! $offering->isWithdrawable()) {
            throw new DomainException('「' . $enrollment->course->name . '」的退选已截止，如需退课请联系教务');
        }

        if ($enrollment->total_score !== null) {
            throw new DomainException('「' . $enrollment->course->name . '」已录入成绩，不能自助退选，请联系教务处理');
        }

        $enrollment->withdraw($student);
        Audit::record('enrollment.withdrawn', $enrollment, '学生退选：' . $enrollment->course->name, [], $student);
    }

    /** 教务代退：不受退选窗口限制，但必须写原因 */
    public function byAdmin(Enrollment $enrollment, User $admin, string $reason): void
    {
        if ($enrollment->isWithdrawn()) {
            throw new DomainException('这条记录已经是退选状态');
        }

        if ($enrollment->offering?->semester?->isArchived()) {
            throw new DomainException('学期已归档，不能修改选课记录');
        }

        $enrollment->withdraw($admin, $reason);

        Audit::record('enrollment.force_withdrawn', $enrollment, '教务代退：' . $enrollment->course->name, [
            'reason' => $reason,
        ], $admin);
    }
}
