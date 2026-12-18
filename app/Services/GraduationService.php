<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\GpaRule;
use App\Models\Program;
use App\Models\User;
use App\Support\GradePoint;

/**
 * 毕业审核：按培养方案的课程类别汇总已获学分，算出缺口。
 */
class GraduationService
{
    /**
     * @return array{
     *   program:?Program, total_required:float, total_earned:float,
     *   categories:array<int,array{category:string,required:float,earned:float,gap:float}>,
     *   graduated:bool, gpa:?float, missing:array<int,string>
     * }
     */
    public function progress(User $student): array
    {
        $program = $this->programFor($student);
        $rows = Enrollment::query()
            ->where('student_id', $student->id)
            ->where('status', Enrollment::STATUS_ENROLLED)
            ->where('score_status', Enrollment::SCORE_PUBLISHED)
            ->whereNotNull('total_score')
            ->with('course')
            ->get();

        $earned = [];
        $gpaRows = [];

        foreach ($rows as $row) {
            if (! GradePoint::passed($row->total_score) || $row->score_note === Enrollment::NOTE_EXEMPT) {
                continue;
            }

            $category = $row->course?->category ?: '必修';
            $earned[$category] = ($earned[$category] ?? 0) + (float) ($row->course?->credit ?? 0);
            $gpaRows[] = ['credit' => (float) ($row->course?->credit ?? 0), 'score' => (float) $row->total_score];
        }

        $required = $program?->ruleMap() ?? array_fill_keys(Course::CATEGORIES, 0.0);
        $categories = [];
        $missing = [];
        $requiredTotal = 0.0;
        $earnedTotal = 0.0;

        foreach ($required as $category => $min) {
            $got = (float) ($earned[$category] ?? 0);
            $gap = max(0, $min - $got);
            $requiredTotal += (float) $min;
            $earnedTotal += $got;
            $categories[] = ['category' => $category, 'required' => (float) $min, 'earned' => $got, 'gap' => round($gap, 1)];

            if ($gap > 0) {
                $missing[] = $category . '还差 ' . rtrim(rtrim(number_format($gap, 1), '0'), '.') . ' 学分';
            }
        }

        $graduated = $program !== null && $missing === [] && $earnedTotal >= $requiredTotal;

        return [
            'program' => $program,
            'total_required' => round($requiredTotal, 1),
            'total_earned' => round($earnedTotal, 1),
            'categories' => $categories,
            'graduated' => $graduated,
            'gpa' => $this->gpa($gpaRows, $student),
            'missing' => $missing,
        ];
    }

    public function programFor(User $student): ?Program
    {
        return $student->program
            ?? Program::where('major_id', $student->major_id)
                ->where('grade_year', $student->grade_year)
                ->where('is_active', true)
                ->latest('id')
                ->first();
    }

    /** 按入学年级取绩点规则，没有则用 4.0 制默认表 */
    public function gpa(array $rows, ?User $student = null): ?float
    {
        $rule = GpaRule::forGrade($student?->grade_year);

        if (! $rule) {
            return GradePoint::gpa($rows);
        }

        return \App\Support\GradeRule::gpa($rows, $rule->table_json);
    }
}
