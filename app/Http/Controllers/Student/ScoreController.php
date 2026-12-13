<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrollment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScoreController extends Controller
{
    public function index(Request $request): View
    {
        $enrollments = $request->user()->enrollments()
            ->with(['course.teacher', 'course.weights'])
            ->get();

        $average = $enrollments->whereNotNull('total_score')->avg('total_score');

        return view('student.scores.index', [
            'enrollments' => $enrollments,
            'average' => $average !== null ? round($average, 1) : null,
        ]);
    }

    public function courses(Request $request): View
    {
        $enrolledIds = $request->user()->enrollments()->pluck('course_id');

        return view('student.courses.index', [
            'courses' => Course::with('teacher')->withCount('enrollments')->orderBy('name')->get(),
            'enrolledIds' => $enrolledIds->all(),
        ]);
    }

    public function enroll(Request $request, Course $course): RedirectResponse
    {
        $exists = Enrollment::where('course_id', $course->id)
            ->where('student_id', $request->user()->id)
            ->exists();

        if ($exists) {
            return back()->with('status', '你已经选过「' . $course->name . '」了');
        }

        Enrollment::create([
            'course_id' => $course->id,
            'student_id' => $request->user()->id,
        ]);

        return back()->with('status', '已选课：' . $course->name);
    }

    public function unenroll(Request $request, Course $course): RedirectResponse
    {
        $deleted = Enrollment::where('course_id', $course->id)
            ->where('student_id', $request->user()->id)
            ->delete();

        return back()->with(
            'status',
            $deleted ? '已退选「' . $course->name . '」' : '你没有选过「' . $course->name . '」'
        );
    }
}
