<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\ExamSchedule;
use App\Models\Semester;
use App\Services\SchedulingService;
use App\Services\WorkloadService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** 教师：监考安排与工作量 */
class DutyController extends Controller
{
    public function exams(Request $request): View
    {
        $teacher = $request->user();
        $semester = Semester::current();

        $exams = ExamSchedule::where(function ($q) use ($teacher) {
            $q->where('invigilator_id', $teacher->id)
                ->orWhereHas('offering', fn ($o) => $o->where('teacher_id', $teacher->id));
        })
            ->with(['offering.course', 'room', 'invigilator'])
            ->orderBy('exam_date')
            ->get();

        return view('teacher.exams', [
            'semester' => $semester,
            'exams' => $exams,
            'conflicts' => $exams->flatMap(fn (ExamSchedule $e) => (new SchedulingService)->examConflicts($e))->unique()->values(),
        ]);
    }

    public function workload(Request $request, WorkloadService $service): View
    {
        $teacher = $request->user();
        $semester = Semester::current();

        return view('teacher.workload', [
            'semester' => $semester,
            'rows' => $service->detail($teacher, $semester),
            'total' => collect($service->detail($teacher, $semester))->sum('hours'),
            'weekly' => (new SchedulingService)->weeklyPeriods($teacher->id, $semester),
        ]);
    }
}
