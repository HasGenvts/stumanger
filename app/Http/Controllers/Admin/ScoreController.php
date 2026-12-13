<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ScoreRequest;
use App\Http\Requests\WeightRequest;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\ScoreWeight;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScoreController extends Controller
{
    public function index(Request $request): View
    {
        $courseId = $request->integer('course_id') ?: null;

        $enrollments = Enrollment::with(['course', 'student'])
            ->when($courseId, fn ($q) => $q->where('course_id', $courseId))
            ->orderBy('course_id')
            ->orderBy('student_id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.scores.index', [
            'enrollments' => $enrollments,
            'courses' => Course::orderBy('name')->get(),
            'courseId' => $courseId,
        ]);
    }

    public function edit(Enrollment $enrollment): View
    {
        $enrollment->load(['course.weights', 'student']);

        return view('admin.scores.edit', compact('enrollment'));
    }

    public function update(ScoreRequest $request, Enrollment $enrollment): RedirectResponse
    {
        $enrollment->fill($request->validated());
        $enrollment->recalculate();

        return redirect()->route('admin.scores.index')->with('status', '成绩已保存，总评自动重算为 ' . $enrollment->total_score);
    }

    public function editWeights(Course $course): View
    {
        $course->load('weights');

        return view('admin.weights.edit', [
            'course' => $course,
            'weights' => $course->weightConfig(),
        ]);
    }

    public function updateWeights(WeightRequest $request, Course $course): RedirectResponse
    {
        $data = $request->validated();

        ScoreWeight::updateOrCreate(['course_id' => $course->id], $data);

        // 权重变了，该课程所有总评要重算
        $course->load('weights');
        $course->enrollments()->with('course.weights')->get()->each->recalculate();

        return redirect()->route('admin.courses.index')->with('status', '「' . $course->name . '」的成绩权重已更新，全部总评已重算');
    }
}
