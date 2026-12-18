<?php

namespace App\Support;

/**
 * 成绩换算：百分制 ↔ 4.0 绩点 + 等级。基数可在 config/grading.php 里调整。
 */
class GradePoint
{
    public static function scale(): array
    {
        return config('grading.scale', [
            [90, 4.0, '优秀'],
            [85, 3.7, '优秀'],
            [82, 3.3, '良好'],
            [78, 3.0, '良好'],
            [75, 2.7, '良好'],
            [72, 2.3, '中等'],
            [68, 2.0, '中等'],
            [64, 1.5, '及格'],
            [60, 1.0, '及格'],
            [0, 0.0, '不及格'],
        ]);
    }

    public static function point(?float $score): ?float
    {
        if ($score === null) {
            return null;
        }

        foreach (self::scale() as [$min, $point]) {
            if ($score >= $min) {
                return (float) $point;
            }
        }

        return 0.0;
    }

    public static function label(?float $score): string
    {
        if ($score === null) {
            return '—';
        }

        foreach (self::scale() as [$min, , $label]) {
            if ($score >= $min) {
                return $label;
            }
        }

        return '不及格';
    }

    public static function passed(?float $score): bool
    {
        return $score !== null && $score >= (float) config('grading.pass_line', 60);
    }

    /**
     * 加权平均绩点：只统计有学分和总评的课程。
     *
     * @param  iterable<int, array{credit:float, score:?float}>  $rows
     */
    public static function gpa(iterable $rows): ?float
    {
        $creditSum = 0.0;
        $pointSum = 0.0;

        foreach ($rows as $row) {
            $score = $row['score'] ?? null;
            if ($score === null) {
                continue;
            }

            $credit = (float) ($row['credit'] ?? 0);
            if ($credit <= 0) {
                continue;
            }

            $creditSum += $credit;
            $pointSum += $credit * (self::point($score) ?? 0);
        }

        return $creditSum > 0 ? round($pointSum / $creditSum, 2) : null;
    }
}
