<?php

namespace App\Actions;

use App\Models\CourseOffering;
use App\Models\Enrollment;
use App\Models\User;
use App\Support\Audit;
use DomainException;

/**
 * 成绩两步发布：教师提交 → 教务发布。撤回同理。
 */
class ManageOfferingGrades
{
    public function submit(CourseOffering $offering, User $teacher): int
    {
        if ($offering->isArchived()) {
            throw new DomainException('学期已归档，成绩不能再提交');
        }

        if (! $offering->canEnterGrades()) {
            throw new DomainException('当前阶段（' . $offering->statusLabel() . '）不能提交成绩');
        }

        $count = $offering->submitGrades();

        if ($count === 0) {
            throw new DomainException('没有可提交的成绩：所有学生要么已提交，要么还没录入总评');
        }

        Audit::record('grade.submitted', $offering, '提交成绩：' . $offering->course->name . '（' . $count . ' 人）', [
            'count' => $count,
        ], $teacher);

        return $count;
    }

    public function publish(CourseOffering $offering, User $admin): int
    {
        $pending = $offering->activeEnrollments()
            ->where('score_status', Enrollment::SCORE_SUBMITTED)
            ->count();

        if ($pending === 0) {
            throw new DomainException('没有待发布的成绩，先让任课教师提交');
        }

        $count = $offering->publishGrades($admin);

        Audit::record('grade.published', $offering, '发布成绩：' . $offering->course->name . '（' . $count . ' 人）', [
            'count' => $count,
        ], $admin);

        return $count;
    }

    public function unpublish(CourseOffering $offering, User $admin): int
    {
        $count = $offering->unpublishGrades();

        Audit::record('grade.unpublished', $offering, '撤回成绩发布：' . $offering->course->name . '（' . $count . ' 人）', [
            'count' => $count,
        ], $admin);

        return $count;
    }
}
