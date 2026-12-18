<?php

namespace App\Services;

use App\Models\CourseOffering;
use App\Models\Evaluation;
use App\Models\EvaluationWindow;
use App\Models\Semester;
use App\Models\User;

/**
 * 学生评教：窗口期开放、一人一课一次、匿名（只存聚合值，不对外暴露学号）。
 */
class EvaluationService
{
    public function window(?Semester $semester): ?EvaluationWindow
    {
        return EvaluationWindow::current($semester);
    }

    public function isOpen(?Semester $semester): bool
    {
        return (bool) $this->window($semester)?->isOpenNow();
    }

    /** 未评教是否影响查成绩 */
    public function blocksScores(User $student, ?Semester $semester): bool
    {
        $window = $this->window($semester);

        if (! $window || ! $window->require_before_scores || ! $window->isOpenNow()) {
            return false;
        }

        $pending = $this->pendingOfferings($student, $semester);

        return $pending->isNotEmpty();
    }

    public function pendingOfferings(User $student, ?Semester $semester)
    {
        if (! $semester) {
            return collect();
        }

        $evaluated = Evaluation::where('student_id', $student->id)->pluck('offering_id');

        return CourseOffering::where('semester_id', $semester->id)
            ->whereHas('activeEnrollments', fn ($q) => $q->where('student_id', $student->id))
            ->whereNotIn('id', $evaluated)
            ->with('course')
            ->get();
    }

    public function submit(User $student, CourseOffering $offering, array $scores, ?string $comment = null): Evaluation
    {
        $clean = [];
        foreach (Evaluation::QUESTIONS as $key => $label) {
            $value = (int) ($scores[$key] ?? 0);
            if ($value < 1 || $value > 5) {
                throw new \DomainException('「' . $label . '」请打 1–5 分');
            }
            $clean[$key] = $value;
        }

        $evaluation = Evaluation::updateOrCreate(
            ['offering_id' => $offering->id, 'student_id' => $student->id],
            ['scores_json' => $clean, 'comment' => $comment, 'submitted_at' => now()],
        );

        \App\Support\Audit::record('evaluation.submitted', $evaluation, '提交评教：' . $offering->course?->name, [], $student);

        return $evaluation;
    }

    /** 教务视角：按课程聚合，不暴露单个学生 */
    public function summary(?Semester $semester): array
    {
        if (! $semester) {
            return [];
        }

        $rows = Evaluation::whereHas('offering', fn ($q) => $q->where('semester_id', $semester->id))
            ->with('offering.course', 'offering.teacher')
            ->get()
            ->groupBy('offering_id');

        return $rows->map(function ($group) {
            $offering = $group->first()->offering;
            $avg = [];
            foreach (Evaluation::QUESTIONS as $key => $label) {
                $avg[$key] = round($group->avg(fn (Evaluation $e) => (float) ($e->scores_json[$key] ?? 0)), 1);
            }

            return [
                'offering' => $offering,
                'count' => $group->count(),
                'average' => round(array_sum($avg) / max(1, count($avg)), 1),
                'per_question' => $avg,
                'comments' => $group->pluck('comment')->filter()->take(3)->all(),
            ];
        })->sortByDesc('average')->values()->all();
    }
}
