<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CourseOffering;
use App\Models\ExamSchedule;
use App\Models\Room;
use App\Models\Semester;
use App\Models\User;
use App\Services\SchedulingService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** 考试安排（含考场/监考冲突检测） */
class ExamController extends Controller
{
    public function index(Request $request, SchedulingService $scheduling): View
    {
        $semesters = Semester::orderByDesc('id')->get();
        $semester = $request->filled('semester_id')
            ? $semesters->firstWhere('id', $request->integer('semester_id')) ?? Semester::current()
            : Semester::current();

        $exams = ExamSchedule::whereHas('offering', fn ($q) => $q->where('semester_id', $semester->id))
            ->with(['offering.course', 'offering.teacher', 'room', 'invigilator'])
            ->orderBy('exam_date')->orderBy('starts_at')
            ->get();

        return view('admin.ops.exams', [
            'semesters' => $semesters,
            'semester' => $semester,
            'exams' => $exams,
            'conflicts' => $exams->flatMap(fn (ExamSchedule $exam) => $scheduling->examConflicts($exam))
                ->unique()
                ->values()
                ->all(),
            'offerings' => CourseOffering::where('semester_id', $semester->id)->with('course')->get(),
            'rooms' => Room::orderBy('name')->get(),
            'teachers' => User::whereHas('role', fn ($q) => $q->where('slug', 'teacher'))->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'offering_id' => ['required', 'exists:course_offerings,id'],
            'exam_date' => ['required', 'date'],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i', 'after:starts_at'],
            'room_id' => ['nullable', 'exists:rooms,id'],
            'invigilator_id' => ['nullable', 'exists:users,id'],
            'note' => ['nullable', 'string', 'max:120'],
        ]);

        $exam = ExamSchedule::create($data);
        Audit::record('exam.created', $exam, '安排考试：' . $exam->offering?->course?->name . ' ' . $exam->exam_date?->toDateString());

        return back()->with('status', '考试已安排，请留意页面上的冲突提示');
    }

    public function destroy(ExamSchedule $exam): RedirectResponse
    {
        Audit::record('exam.deleted', $exam, '删除考试安排');
        $exam->delete();

        return back()->with('status', '考试安排已删除');
    }
}
