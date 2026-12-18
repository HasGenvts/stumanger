<?php

namespace App\Support;

/**
 * 把“周二 3-4 节 · 教学楼 A305”这类排课字符串解析成可比较的时间片，
 * 用于选课冲突检测与课表渲染。解析不出来的排课不参与冲突判断。
 */
class ScheduleParser
{
    public const DAYS = [1 => '周一', 2 => '周二', 3 => '周三', 4 => '周四', 5 => '周五', 6 => '周六', 7 => '周日'];

    /** @return array<int, array{day:int, start:int, end:int}> */
    public static function slots(?string $schedule): array
    {
        if (! $schedule) {
            return [];
        }

        $dayMap = ['一' => 1, '二' => 2, '三' => 3, '四' => 4, '五' => 5, '六' => 6, '日' => 7, '天' => 7];
        $slots = [];

        if (! preg_match_all('/(?:周|星期)([一二三四五六日天])\s*([0-9]{1,2})(?:\s*[-–~至]\s*([0-9]{1,2}))?\s*节?/u', $schedule, $matches, PREG_SET_ORDER)) {
            return [];
        }

        foreach ($matches as $match) {
            $day = $dayMap[$match[1]] ?? null;
            if (! $day) {
                continue;
            }

            $start = (int) $match[2];
            $end = isset($match[3]) && $match[3] !== '' ? (int) $match[3] : $start;
            $slots[] = ['day' => $day, 'start' => min($start, $end), 'end' => max($start, $end)];
        }

        return $slots;
    }

    /** 两组时间片是否重叠 */
    public static function conflicts(?string $a, ?string $b): bool
    {
        $slotsA = self::slots($a);
        $slotsB = self::slots($b);

        foreach ($slotsA as $x) {
            foreach ($slotsB as $y) {
                if ($x['day'] === $y['day'] && $x['start'] <= $y['end'] && $y['start'] <= $x['end']) {
                    return true;
                }
            }
        }

        return false;
    }

    /** 给课表用：把排课拆成人话 */
    public static function label(?string $schedule): string
    {
        $slots = self::slots($schedule);

        if ($slots === []) {
            return $schedule ?: '未排课';
        }

        return implode('、', array_map(
            fn ($slot) => self::DAYS[$slot['day']] . ' ' . $slot['start'] . '-' . $slot['end'] . ' 节',
            $slots,
        ));
    }
}
