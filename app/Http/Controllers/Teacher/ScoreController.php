<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\ScoreRequest;
use App\Models\Course;
use App\Models\Enrollment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScoreController extends Controller
{
    public function index(Request $request, Course $course): View
    {
        $this->ensureOwns($request, $course);

        $course->load('weights');

        return view('teacher.scores.index', [
            'course' => $course,
            'enrollments' => $course->enrollments()->with('student')->orderBy('student_id')->get(),
            'weights' => $course->weightConfig(),
        ]);
    }

    public function update(ScoreRequest $request, Course $course, Enrollment $enrollment): RedirectResponse
    {
        $this->ensureOwns($request, $course);

        abort_unless($enrollment->course_id === $course->id, 404);

        $enrollment->fill($request->validated());
        $enrollment->recalculate();

        $summary = $enrollment->total_score === null
            ? '总评待补全（四项成绩都填好才会计算）'
            : '总评 ' . $enrollment->total_score;

        return back()->with('status', $enrollment->student->name . ' 的成绩已保存，' . $summary);
    }

    private function ensureOwns(Request $request, Course $course): void
    {
        abort_unless($course->teacher_id === $request->user()->id, 403, '只能管理自己课程的成绩');
    }
}
