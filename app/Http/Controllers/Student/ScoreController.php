<?php

namespace App\Http\Controllers\Student;

use App\Actions\EnrollStudent;
use App\Actions\WithdrawEnrollment;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseOffering;
use App\Models\Enrollment;
use App\Models\Semester;
use App\Models\Waitlist;
use App\Services\EnrollmentService;
use App\Services\StatsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScoreController extends Controller
{
    /** 成绩单：只看已发布成绩，可按学期切换 */
    public function index(Request $request, StatsService $stats): View
    {
        $semesters = Semester::orderByDesc('id')->get();
        $semester = $request->filled('semester_id')
            ? $semesters->firstWhere('id', $request->integer('semester_id')) ?? Semester::current()
            : Semester::current();

        $enrollments = $request->user()->enrollments()
            ->active()
            ->whereHas('offering', fn ($q) => $q->where('semester_id', $semester->id))
            ->with(['course.teacher', 'offering'])
            ->get();

        $published = $enrollments->filter(fn (Enrollment $e) => $e->isPublished());

        return view('student.scores.index', [
            'semesters' => $semesters,
            'semester' => $semester,
            'published' => $published->sortBy(fn ($e) => $e->course?->name)->values(),
            'pending' => $enrollments->where('score_status', Enrollment::SCORE_SUBMITTED)->count(),
            'draft' => $enrollments->where('score_status', Enrollment::SCORE_DRAFT)->count(),
            'summary' => $stats->studentSummary($enrollments),
        ]);
    }

    public function courses(Request $request, EnrollmentService $service): View
    {
        $semester = Semester::current();
        $student = $request->user();

        $offerings = CourseOffering::where('semester_id', $semester->id)
            ->with(['course.teacher', 'room'])
            ->withCount('activeEnrollments')
            ->get()
            ->sortBy(fn (CourseOffering $offering) => $offering->course?->name)
            ->values();

        $enrolledOfferingIds = $student->enrollments()
            ->active()
            ->pluck('offering_id')
            ->all();

        // 时间冲突的课直接标出来，点之前就知道会撞
        $mySchedules = CourseOffering::whereIn('id', $enrolledOfferingIds)->pluck('schedule', 'id');

        $round = $service->openRound($semester);
        $waitlists = Waitlist::where('student_id', $student->id)
            ->where('status', Waitlist::STATUS_WAITING)
            ->get()
            ->keyBy('offering_id');

        // 先修课检查结果：每门课列出缺口，学生一眼知道为什么选不了
        $blocked = [];
        foreach ($offerings as $offering) {
            if ($offering->course) {
                $failures = $service->prerequisiteFailures($student, $offering->course);
                if ($failures !== []) {
                    $blocked[$offering->id] = $failures;
                }
            }
        }

        return view('student.courses.index', [
            'offerings' => $offerings,
            'enrolledOfferingIds' => $enrolledOfferingIds,
            'mySchedules' => $mySchedules,
            'semester' => $semester,
            'round' => $round,
            'creditCap' => $service->creditCap($student, $semester),
            'creditsUsed' => $service->creditsUsed($student, $semester),
            'waitlists' => $waitlists,
            'blocked' => $blocked,
        ]);
    }

    public function enroll(Request $request, Course $course, EnrollmentService $service): RedirectResponse
    {
        $offering = $course->currentOffering();

        if (! $offering) {
            return back()->with('error', '「' . $course->name . '」本学期没有开课');
        }

        try {
            $result = $service->enroll($request->user(), $offering);
        } catch (\App\Exceptions\EnrollmentBlocked|\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with($result['status'] === 'waitlisted' ? 'error' : 'status', $result['message']);
    }

    public function unenroll(Request $request, Course $course, WithdrawEnrollment $action): RedirectResponse
    {
        $offering = $course->currentOffering();

        $enrollment = Enrollment::where('offering_id', $offering->id)
            ->where('student_id', $request->user()->id)
            ->active()
            ->first();

        if (! $enrollment) {
            return back()->with('status', '你没有选过「' . $course->name . '」');
        }

        try {
            $action->byStudent($enrollment, $request->user());
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        // 有人退选，候补队列自动递补队首
        $promoted = (new EnrollmentService)->promoteNext($offering);

        return back()->with('status', '已退选「' . $course->name . '」（记录保留，成绩痕迹不丢失）'
            . ($promoted ? '，候补学生已自动递补 1 人' : ''));
    }
}
