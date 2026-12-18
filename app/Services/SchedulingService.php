<?php

namespace App\Services;

use App\Models\ChangeRequest;
use App\Models\CourseOffering;
use App\Models\ExamSchedule;
use App\Models\Room;
use App\Models\Semester;
use App\Support\ScheduleParser;

/**
 * 排课约束：教室 / 教师 / 班级三重冲突检查，只做“校验 + 建议”，不自动排课。
 */
class SchedulingService
{
    /**
     * @return array<int, string> 冲突说明
     */
    public function conflicts(CourseOffering $offering, ?string $schedule = null, ?int $roomId = null, ?int $teacherId = null): array
    {
        $schedule = $schedule ?? $offering->schedule;
        $roomId = $roomId ?? $offering->room_id;
        $teacherId = $teacherId ?? $offering->teacher_id;
        $semesterId = $offering->semester_id;
        $issues = [];

        if (! $schedule || ScheduleParser::slots($schedule) === []) {
            return ['排课格式无法识别，建议写成「周二 3-4 节」'];
        }

        $others = CourseOffering::where('semester_id', $semesterId)
            ->where('id', '!=', $offering->id)
            ->with(['course', 'room', 'teacher'])
            ->get();

        foreach ($others as $other) {
            if (! ScheduleParser::conflicts($schedule, $other->schedule)) {
                continue;
            }

            if ($roomId && $other->room_id === $roomId) {
                $issues[] = '教室冲突：' . ($other->room?->label() ?: '同一教室') . ' 已被「' . $other->course?->name . '」占用';
            }

            if ($teacherId && $other->teacher_id === $teacherId) {
                $issues[] = '教师冲突：' . ($other->teacher?->name ?: '同一位教师') . ' 同一时段还在上「' . $other->course?->name . '」';
            }

            $sameClass = $this->classOverlap($offering, $other);
            if ($sameClass) {
                $issues[] = '班级冲突：与「' . $other->course?->name . '」撞了同一批学生的课';
            }
        }

        return $issues;
    }

    /** 两门课有共同在册学生即视为班级冲突 */
    private function classOverlap(CourseOffering $a, CourseOffering $b): bool
    {
        $aStudents = $a->activeEnrollments()->pluck('student_id');
        if ($aStudents->isEmpty()) {
            return false;
        }

        return $b->activeEnrollments()->whereIn('student_id', $aStudents)->exists();
    }

    /** 按容量和时间空档给几个可用的教室建议 */
    public function suggestRooms(CourseOffering $offering, int $limit = 5): array
    {
        $slots = ScheduleParser::slots($offering->schedule);
        $busy = collect();

        if ($slots !== []) {
            $busy = CourseOffering::where('semester_id', $offering->semester_id)
                ->whereNotNull('room_id')
                ->where('id', '!=', $offering->id)
                ->get()
                ->filter(fn (CourseOffering $o) => ScheduleParser::conflicts($offering->schedule, $o->schedule))
                ->pluck('room_id');
        }

        return Room::whereNotIn('id', $busy)
            ->where('capacity', '>=', $offering->capacity ?? 0)
            ->orderBy('capacity')
            ->limit($limit)
            ->get()
            ->all();
    }

    /** 考试安排冲突：同教室同日期时段 */
    public function examConflicts(ExamSchedule $exam, ?int $roomId = null, ?int $invigilatorId = null): array
    {
        $roomId = $roomId ?? $exam->room_id;
        $invigilatorId = $invigilatorId ?? $exam->invigilator_id;
        $issues = [];

        $others = ExamSchedule::where('exam_date', 'like', $exam->exam_date?->toDateString() . '%')
            ->where('id', '!=', $exam->id)
            ->where('starts_at', '<', $exam->ends_at)
            ->where('ends_at', '>', $exam->starts_at)
            ->with(['offering.course', 'room'])
            ->get();

        foreach ($others as $other) {
            if ($roomId && $other->room_id === $roomId) {
                $issues[] = '考场冲突：' . ($other->room?->label() ?: '同一教室') . ' 同时安排了「' . $other->offering?->course?->name . '」';
            }
            if ($invigilatorId && $other->invigilator_id === $invigilatorId) {
                $issues[] = '监考冲突：该教师同时段已在「' . $other->offering?->course?->name . '」监考';
            }
        }

        return $issues;
    }

    /** 调课申请通过后要落的排课字符串 */
    public function applyChange(ChangeRequest $request): void
    {
        $offering = $request->offering;

        if ($request->type === 'cancel') {
            $offering->forceFill(['status' => CourseOffering::STATUS_CLOSED])->save();

            return;
        }

        $offering->forceFill(['schedule' => $request->to_schedule])->save();
    }

    /** 教师本学期周课时（节/周） */
    public function weeklyPeriods(int $teacherId, Semester $semester): int
    {
        return CourseOffering::where('teacher_id', $teacherId)
            ->where('semester_id', $semester->id)
            ->get()
            ->sum(fn (CourseOffering $o) => collect($o->slots())->sum(fn ($s) => $s['end'] - $s['start'] + 1));
    }
}
