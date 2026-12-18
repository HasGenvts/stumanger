<?php

namespace App\Services;

use App\Models\CourseOffering;
use App\Models\Semester;
use App\Models\User;
use App\Support\ScheduleParser;

/**
 * 课表：把开课实例的排课字符串摊到“周几 × 第几节”的格子里，并生成 .ics 日历。
 */
class TimetableService
{
    public const PERIODS = 12;

    /** @return array{slots:array, offerings:\Illuminate\Support\Collection} */
    public function forUser(User $user, Semester $semester): array
    {
        $offerings = $user->isTeacher()
            ? $user->offeringsTaught()->where('semester_id', $semester->id)->with('course')->get()
            : $user->enrollments()->active()
                ->whereHas('offering', fn ($q) => $q->where('semester_id', $semester->id))
                ->with('offering.course')
                ->get()
                ->pluck('offering')
                ->filter();

        $cells = [];

        foreach ($offerings as $offering) {
            foreach ($offering->slots() as $slot) {
                for ($period = $slot['start']; $period <= $slot['end']; $period++) {
                    $cells[$slot['day']][$period][] = [
                        'name' => $offering->course?->name,
                        'teacher' => $offering->teacher?->name,
                        'room' => $this->room($offering->schedule),
                    ];
                }
            }
        }

        return ['cells' => $cells, 'offerings' => $offerings, 'semester' => $semester];
    }

    public function room(?string $schedule): string
    {
        if (! $schedule) {
            return '';
        }

        $parts = preg_split('/[·,，]/u', $schedule);

        return trim((string) end($parts));
    }

    /** iCalendar 文本：开学第一周起，每周同一时间，共 16 周 */
    public function ics(User $user, Semester $semester): string
    {
        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Score Manager//Timetable//CN',
            'CALSCALE:GREGORIAN',
            'X-WR-CALNAME:' . $semester->name . ' 课表',
        ];

        $data = $this->forUser($user, $semester);
        $start = $semester->starts_on ? $semester->starts_on->copy() : now()->startOfWeek();

        foreach ($data['offerings'] as $offering) {
            $slots = $offering->slots();

            if ($slots === []) {
                continue;
            }

            $summary = $offering->course?->name ?? '课程';
            $location = $this->room($offering->schedule);

            foreach ($slots as $slot) {
                // 找到开学后第一个匹配的星期几
                $first = $start->copy();
                while ((int) $first->dayOfWeekIso !== $slot['day']) {
                    $first->addDay();
                }

                $begin = $first->copy()->setTime(8, 0)->addMinutes(($slot['start'] - 1) * 45);
                $end = $first->copy()->setTime(8, 0)->addMinutes(($slot['end']) * 45);

                $lines[] = 'BEGIN:VEVENT';
                $lines[] = 'UID:' . $offering->id . '-' . $slot['day'] . '-' . $slot['start'] . '@score-manager';
                $lines[] = 'DTSTAMP:' . now()->utc()->format('Ymd\THis\Z');
                $lines[] = 'DTSTART;TZID=Asia/Shanghai:' . $begin->format('Ymd\THis');
                $lines[] = 'DTEND;TZID=Asia/Shanghai:' . $end->format('Ymd\THis');
                $lines[] = 'RRULE:FREQ=WEEKLY;COUNT=16';
                $lines[] = 'SUMMARY:' . $this->escape($summary);
                if ($location !== '') {
                    $lines[] = 'LOCATION:' . $this->escape($location);
                }
                $lines[] = 'END:VEVENT';
            }
        }

        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", $lines) . "\r\n";
    }

    private function escape(string $text): string
    {
        return str_replace([',', ';', "\n"], ['\\,', '\\;', '\\n'], $text);
    }

    /** 给视图用的表头 */
    public function days(): array
    {
        return ScheduleParser::DAYS;
    }

    public static function periodTime(int $period): string
    {
        $start = now()->setTime(8, 0)->addMinutes(($period - 1) * 45);

        return $start->format('H:i');
    }
}
