<?php

namespace App\Services;

use App\Models\CourseOffering;
use App\Models\Enrollment;
use App\Models\Semester;
use App\Support\GradePoint;

/**
 * 统计：通过率、分数段分布、课程排行、教师工作量。
 * 数据量不大，直接内存聚合，避免一堆 group by 方言差异。
 */
class StatsService
{
    public function dashboard(Semester $semester): array
    {
        $enrollments = Enrollment::query()
            ->active()
            ->whereHas('offering', fn ($q) => $q->where('semester_id', $semester->id))
            ->with(['course', 'offering.teacher'])
            ->get();

        $scored = $enrollments->whereNotNull('total_score');

        $distribution = [
            '90-100' => 0, '80-89' => 0, '70-79' => 0, '60-69' => 0, '0-59' => 0,
        ];

        foreach ($scored as $enrollment) {
            $score = (float) $enrollment->total_score;
            $bucket = $score >= 90 ? '90-100' : ($score >= 80 ? '80-89' : ($score >= 70 ? '70-79' : ($score >= 60 ? '60-69' : '0-59')));
            $distribution[$bucket]++;
        }

        $courseRows = $enrollments->groupBy('offering_id')->map(function ($rows) {
            /** @var CourseOffering|null $offering */
            $offering = $rows->first()?->offering;
            $scores = $rows->whereNotNull('total_score');

            return [
                'offering' => $offering,
                'course' => $rows->first()?->course,
                'teacher' => $offering?->teacher?->name ?? '待安排',
                'enrolled' => $rows->count(),
                'avg' => $scores->isNotEmpty() ? round($scores->avg('total_score'), 1) : null,
                'pass_rate' => $scores->isNotEmpty()
                    ? (int) round($scores->filter(fn ($e) => GradePoint::passed($e->total_score))->count() / $scores->count() * 100)
                    : null,
                'max' => $scores->isNotEmpty() ? $scores->max('total_score') : null,
                'min' => $scores->isNotEmpty() ? $scores->min('total_score') : null,
                'gpa' => GradePoint::gpa($scores->map(fn ($e) => [
                    'credit' => $e->course?->credit ?? 0,
                    'score' => $e->total_score,
                ])),
            ];
        })->sortByDesc('enrolled')->values();

        $workload = $enrollments->groupBy(fn ($e) => $e->offering?->teacher_id)->map(function ($rows) {
            $offering = $rows->first()?->offering;
            $periods = collect($rows->pluck('offering')->unique('id'))
                ->sum(fn ($o) => collect($o?->slots() ?? [])->sum(fn ($s) => $s['end'] - $s['start'] + 1));

            return [
                'teacher' => $offering?->teacher?->name ?? '待安排',
                'offerings' => $rows->pluck('offering_id')->unique()->count(),
                'students' => $rows->count(),
                'weekly_periods' => $periods,
                'semester_periods' => $periods * 16,
            ];
        })->sortByDesc('students')->values();

        return [
            'total_enrollments' => $enrollments->count(),
            'scored' => $scored->count(),
            'average' => $scored->isNotEmpty() ? round($scored->avg('total_score'), 1) : null,
            'pass_rate' => $scored->isNotEmpty()
                ? (int) round($scored->filter(fn ($e) => GradePoint::passed($e->total_score))->count() / $scored->count() * 100)
                : null,
            'distribution' => $distribution,
            'courses' => $courseRows,
            'workload' => $workload,
            'gpa' => GradePoint::gpa($scored->map(fn ($e) => [
                'credit' => $e->course?->credit ?? 0,
                'score' => $e->total_score,
            ])),
        ];
    }

    /** 学生个人：按学期聚合的 GPA 与学分 */
    public function studentSummary($enrollments): array
    {
        $published = $enrollments->filter(fn (Enrollment $e) => $e->isPublished());
        $scored = $published->whereNotNull('total_score');

        return [
            'credits' => round($scored->sum(fn (Enrollment $e) => (float) ($e->course?->credit ?? 0)), 1),
            'passed_credits' => round($scored->filter(fn (Enrollment $e) => GradePoint::passed($e->total_score))
                ->sum(fn (Enrollment $e) => (float) ($e->course?->credit ?? 0)), 1),
            'average' => $scored->isNotEmpty() ? round($scored->avg('total_score'), 1) : null,
            'gpa' => GradePoint::gpa($scored->map(fn (Enrollment $e) => [
                'credit' => $e->course?->credit ?? 0,
                'score' => $e->total_score,
            ])),
            'failed' => $scored->filter(fn (Enrollment $e) => ! GradePoint::passed($e->total_score))->count(),
        ];
    }
}
