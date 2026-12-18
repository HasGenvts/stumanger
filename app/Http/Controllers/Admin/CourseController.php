<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CourseRequest;
use App\Models\Course;
use App\Models\ScoreWeight;
use App\Models\Semester;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CourseController extends Controller
{
    public function index(Request $request): View
    {
        $semester = Semester::current();
        $keyword = trim($request->string('q')->toString());
        $teacherId = $request->integer('teacher_id') ?: null;
        $sort = $request->string('sort')->toString() ?: 'id';

        $courses = Course::with(['teacher', 'offerings' => fn ($q) => $q->where('semester_id', $semester->id)])
            ->withCount('activeEnrollments')
            ->when($keyword !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$keyword}%")
                ->orWhere('code', 'like', "%{$keyword}%")))
            ->when($teacherId, fn ($q) => $q->where('teacher_id', $teacherId))
            ->orderBy(match ($sort) {
                'name' => 'name',
                'credit' => 'credit',
                default => 'id',
            }, $sort === 'name' ? 'asc' : 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('admin.courses.index', [
            'courses' => $courses,
            'semester' => $semester,
            'keyword' => $keyword,
            'teacherId' => $teacherId,
            'sort' => $sort,
            'teachers' => $this->teachers(),
        ]);
    }

    public function create(): View
    {
        return view('admin.courses.create', [
            'teachers' => $this->teachers(),
            'semester' => Semester::current(),
        ]);
    }

    public function store(CourseRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['credit'] = $data['credit'] ?? 3.0;

        $course = Course::create($data);

        // 当前学期同步开一条开课实例，并带上默认 20/20/20/40 权重
        $offering = $course->currentOffering();
        ScoreWeight::firstOrCreate(['offering_id' => $offering->id], [
            'course_id' => $course->id,
            'usual' => 0.2, 'midterm' => 0.2, 'lab' => 0.2, 'final' => 0.4,
        ]);

        Audit::record('course.created', $course, '新建课程：' . $course->name, [
            'credit' => $course->credit,
        ]);

        return redirect()->route('admin.courses.index')->with('status', '课程「' . $course->name . '」已创建，并在本学期开课');
    }

    public function edit(Course $course): View
    {
        return view('admin.courses.edit', [
            'course' => $course,
            'teachers' => $this->teachers(),
            'semester' => Semester::current(),
        ]);
    }

    public function update(CourseRequest $request, Course $course): RedirectResponse
    {
        $data = $request->validated();
        $course->update($data);

        // 教师调整要同步到本学期开课实例
        $offering = $course->currentOffering();
        $offering->teacher_id = $course->teacher_id;
        $offering->save();

        Audit::record('course.updated', $course, '修改课程：' . $course->name);

        return redirect()->route('admin.courses.index')->with('status', '课程「' . $course->name . '」已更新');
    }

    /** 软删除：进回收站，可恢复 */
    public function destroy(Course $course): RedirectResponse
    {
        $name = $course->name;
        $course->delete();

        Audit::record('course.deleted', $course, '删除课程：' . $name . '（已进回收站）');

        return redirect()->route('admin.courses.index')->with('status', '课程「' . $name . '」已移入回收站，可在回收站恢复');
    }

    private function teachers()
    {
        return User::whereHas('role', fn ($q) => $q->where('slug', 'teacher'))
            ->orderBy('name')
            ->get();
    }
}
