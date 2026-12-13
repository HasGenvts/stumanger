<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CourseRequest;
use App\Models\Course;
use App\Models\ScoreWeight;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CourseController extends Controller
{
    public function index(): View
    {
        $courses = Course::with('teacher')
            ->withCount('enrollments')
            ->orderBy('id')
            ->paginate(15);

        return view('admin.courses.index', compact('courses'));
    }

    public function create(): View
    {
        return view('admin.courses.create', [
            'teachers' => $this->teachers(),
        ]);
    }

    public function store(CourseRequest $request): RedirectResponse
    {
        $course = Course::create($request->validated());

        // 新课程默认 20/20/20/40 权重
        ScoreWeight::firstOrCreate(['course_id' => $course->id], [
            'usual' => 0.2, 'midterm' => 0.2, 'lab' => 0.2, 'final' => 0.4,
        ]);

        return redirect()->route('admin.courses.index')->with('status', '课程「' . $course->name . '」已创建');
    }

    public function edit(Course $course): View
    {
        return view('admin.courses.edit', [
            'course' => $course,
            'teachers' => $this->teachers(),
        ]);
    }

    public function update(CourseRequest $request, Course $course): RedirectResponse
    {
        $course->update($request->validated());

        return redirect()->route('admin.courses.index')->with('status', '课程「' . $course->name . '」已更新');
    }

    public function destroy(Course $course): RedirectResponse
    {
        $name = $course->name;
        $course->delete();

        return redirect()->route('admin.courses.index')->with('status', '课程「' . $name . '」及其选课记录已删除');
    }

    private function teachers()
    {
        return \App\Models\User::whereHas('role', fn ($q) => $q->where('slug', 'teacher'))
            ->orderBy('name')
            ->get();
    }
}
