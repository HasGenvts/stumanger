<?php

namespace App\Services;

use App\Models\CourseOffering;
use App\Models\Enrollment;
use App\Models\Semester;
use App\Models\User;

/**
 * 教学工作量：周学时 × 16 周 × 系数，再按课程类型加权，给人事核算用。
 */
class WorkloadService
{
    public function forSemester(Semester $semester): array
    {
        $offerings = CourseOffering::where('semester_id', $semester->id)
            ->with(['course', 'teacher', 'room'])
            ->get();

        return $offerings->groupBy(fn (CourseOffering $o) => $o->teacher_id ?? 0)
            ->map(function ($rows) {
                $teacher = $rows->first()->teacher;
                $weekly = 0;
                $weighted = 0.0;
                $students = 0;

                foreach ($rows as $offering) {
                    $periods = collect($offering->slots())->sum(fn ($s) => $s['end'] - $s['start'] + 1);
                    $coef = (float) ($offering->coefficient ?: 1);
                    $classSize = $offering->activeEnrollments()->count();
                    // 合班系数：超过 60 人每多 20 人加 0.1
                    $sizeCoef = $classSize > 60 ? 1 + min(0.5, (int) (($classSize - 60) / 20) * 0.1) : 1;
                    $weekly += $periods;
                    $weighted += $periods * 16 * $coef * $sizeCoef;
                    $students += $classSize;
                }

                return [
                    'teacher' => $teacher?->name ?? '待安排',
                    'offerings' => $rows->count(),
                    'weekly_periods' => $weekly,
                    'semester_periods' => $weekly * 16,
                    'weighted_hours' => round($weighted, 1),
                    'students' => $students,
                ];
            })
            ->sortByDesc('weighted_hours')
            ->values()
            ->all();
    }

    /** 单个教师某学期明细 */
    public function detail(User $teacher, Semester $semester): array
    {
        return CourseOffering::where('teacher_id', $teacher->id)
            ->where('semester_id', $semester->id)
            ->with(['course', 'room'])
            ->get()
            ->map(function (CourseOffering $offering) {
                $periods = collect($offering->slots())->sum(fn ($s) => $s['end'] - $s['start'] + 1);
                $students = $offering->activeEnrollments()->count();

                return [
                    'course' => $offering->course?->name,
                    'class_name' => $offering->course?->category,
                    'periods' => $periods,
                    'coefficient' => (float) ($offering->coefficient ?: 1),
                    'students' => $students,
                    'hours' => round($periods * 16 * (float) ($offering->coefficient ?: 1), 1),
                ];
            })
            ->all();
    }

    public function studentCount(Semester $semester): int
    {
        return Enrollment::active()
            ->whereHas('offering', fn ($q) => $q->where('semester_id', $semester->id))
            ->distinct('student_id')
            ->count('student_id');
    }
}
