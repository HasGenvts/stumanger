<?php

namespace App\Support;

/** 按 gpa_rules 里的换算表算绩点（表格式：{"90":4.0,"85":3.7,...}） */
class GradeRule
{
    public static function point(?float $score, array $table): ?float
    {
        if ($score === null) {
            return null;
        }

        krsort($table, SORT_NUMERIC);

        foreach ($table as $min => $point) {
            if ($score >= (float) $min) {
                return (float) $point;
            }
        }

        return 0.0;
    }

    /** @param iterable<int, array{credit:float, score:?float}> $rows */
    public static function gpa(iterable $rows, array $table): ?float
    {
        $creditSum = 0.0;
        $pointSum = 0.0;

        foreach ($rows as $row) {
            $score = $row['score'] ?? null;
            $credit = (float) ($row['credit'] ?? 0);

            if ($score === null || $credit <= 0) {
                continue;
            }

            $creditSum += $credit;
            $pointSum += $credit * (self::point($score, $table) ?? 0);
        }

        return $creditSum > 0 ? round($pointSum / $creditSum, 2) : null;
    }
}
