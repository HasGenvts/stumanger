<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ManageOfferingGrades;
use App\Actions\WithdrawEnrollment;
use App\Http\Controllers\Controller;
use App\Http\Requests\ScoreRequest;
use App\Http\Requests\WeightRequest;
use App\Models\Course;
use App\Models\CourseOffering;
use App\Models\Enrollment;
use App\Models\ScoreWeight;
use App\Models\Semester;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScoreController extends Controller
{
    public function index(Request $request): View
    {
        $semester = Semester::current();
        $courseId = $request->integer('course_id') ?: null;
        $status = $request->string('status')->toString() ?: null;
        $keyword = trim($request->string('q')->toString());

        $enrollments = Enrollment::with(['course', 'student', 'offering'])
            ->whereHas('offering', fn ($q) => $q->where('semester_id', $request->integer('semester_id') ?: $semester->id))
            ->when($courseId, fn ($q) => $q->where('course_id', $courseId))
            ->when($status, fn ($q) => $q->where('score_status', $status))
            ->when($keyword !== '', fn ($q) => $q->whereHas('student', fn ($s) => $s
                ->where('name', 'like', "%{$keyword}%")
                ->orWhere('student_no', 'like', "%{$keyword}%")))
            ->orderBy('course_id')
            ->orderBy('student_id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.scores.index', [
            'enrollments' => $enrollments,
            'courses' => Course::orderBy('name')->get(),
            'courseId' => $courseId,
            'status' => $status,
            'keyword' => $keyword,
            'semester' => $semester,
        ]);
    }

    public function edit(Enrollment $enrollment): View
    {
        $enrollment->load(['offering.weights', 'course', 'student', 'logs.user']);

        return view('admin.scores.edit', compact('enrollment'));
    }

    public function update(ScoreRequest $request, Enrollment $enrollment): RedirectResponse
    {
        if ($enrollment->isPublished()) {
            return back()->with('error', '成绩已发布，需要先在开课管理里撤回发布才能修改');
        }

        if ($enrollment->offering?->semester?->isArchived()) {
            return back()->with('error', '学期已归档，成绩不能再改');
        }

        $old = $enrollment->total_score;
        $enrollment->applyScores($request->validated(), $request->user(), $request->string('reason')->toString() ?: null);

        return redirect()
            ->route('admin.scores.index', array_filter(['course_id' => $enrollment->course_id]))
            ->with('status', "成绩已保存（总评 {$old} → {$enrollment->total_score}），改动已留痕");
    }

    /** 教务代退 */
    public function withdraw(Request $request, Enrollment $enrollment, WithdrawEnrollment $action): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:2', 'max:200'],
        ], [], ['reason' => '代退原因']);

        try {
            $action->byAdmin($enrollment, $request->user(), $data['reason']);
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', '已代退「' . $enrollment->course?->name . '」· ' . $enrollment->student?->name);
    }

    public function publish(Request $request, CourseOffering $offering, ManageOfferingGrades $action): RedirectResponse
    {
        try {
            $count = $action->publish($offering, $request->user());
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', "「{$offering->course->name}」已发布 {$count} 条成绩，学生现在能看到了");
    }

    public function unpublish(Request $request, CourseOffering $offering, ManageOfferingGrades $action): RedirectResponse
    {
        $count = $action->unpublish($offering, $request->user());

        return back()->with('status', "「{$offering->course->name}」已撤回发布（{$count} 条），教师可以继续改分");
    }

    public function editWeights(Course $course): View
    {
        $offering = $course->currentOffering();
        $offering->load('weights');

        return view('admin.weights.edit', [
            'course' => $course,
            'offering' => $offering,
            'weights' => $offering->weightConfig(),
        ]);
    }

    public function updateWeights(WeightRequest $request, Course $course): RedirectResponse
    {
        $offering = $course->currentOffering();

        if ($offering->isArchived()) {
            return back()->with('error', '学期已归档，权重不能再改');
        }

        $data = $request->validated();

        ScoreWeight::updateOrCreate(
            ['offering_id' => $offering->id],
            $data + ['course_id' => $course->id],
        );

        $offering->load('weights');
        $offering->enrollments()->each(fn (Enrollment $enrollment) => $enrollment->recalculate());

        Audit::record('score.updated', $offering, '调整权重：' . $course->name, $data);

        return redirect()->route('admin.courses.index')->with('status', '「' . $course->name . '」的成绩权重已更新，全部总评已重算');
    }
}
