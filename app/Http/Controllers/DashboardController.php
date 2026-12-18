<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\CourseOffering;
use App\Models\Enrollment;
use App\Models\Semester;
use App\Models\User;
use App\Services\StatsService;
use App\Support\GradePoint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        return redirect()->to($request->user()->homeRoute());
    }

    public function admin(StatsService $stats): View
    {
        $semester = Semester::current();
        $data = $stats->dashboard($semester);

        // 待发布：已提交但没发布的成绩
        $pendingPublish = CourseOffering::where('semester_id', $semester->id)
            ->with('course')
            ->withCount(['activeEnrollments as pending_count' => fn ($q) => $q->where('score_status', Enrollment::SCORE_SUBMITTED)])
            ->whereHas('activeEnrollments', fn ($q) => $q->where('score_status', Enrollment::SCORE_SUBMITTED))
            ->get();

        return view('dashboards.admin', [
            'semester' => $semester,
            'stats' => $data,
            'courseCount' => CourseOffering::where('semester_id', $semester->id)->count(),
            'studentCount' => Enrollment::active()->distinct('student_id')->count('student_id'),
            'teacherCount' => CourseOffering::where('semester_id', $semester->id)
                ->whereNotNull('teacher_id')->distinct('teacher_id')->count('teacher_id'),
            'pendingPublish' => $pendingPublish,
            'announcements' => $this->announcements(),
            'recentAudit' => AuditLog::with('user')->latest('id')->limit(6)->get(),
        ]);
    }

    public function teacher(Request $request): View
    {
        $semester = Semester::current();

        $offerings = $request->user()->offeringsTaught()
            ->where('semester_id', $semester->id)
            ->with('course')
            ->get()
            ->sortBy(fn (CourseOffering $offering) => $offering->course?->name)
            ->values();

        $pendingRows = Enrollment::whereIn('offering_id', $offerings->pluck('id'))
            ->active()
            ->where('score_status', Enrollment::SCORE_DRAFT)
            ->count();

        return view('dashboards.teacher', compact('offerings', 'semester', 'pendingRows'))
            ->with('announcements', $this->announcements());
    }

    public function student(Request $request): View
    {
        $semester = Semester::current();

        $enrollments = $request->user()->enrollments()
            ->active()
            ->whereHas('offering', fn ($q) => $q->where('semester_id', $semester->id))
            ->with(['course.teacher', 'offering'])
            ->get();

        $published = $enrollments->filter(fn (Enrollment $e) => $e->isPublished());
        $scored = $published->whereNotNull('total_score');

        return view('dashboards.student', [
            'enrollments' => $enrollments,
            'published' => $published,
            'average' => $scored->isNotEmpty() ? round($scored->avg('total_score'), 1) : null,
            'gpa' => GradePoint::gpa($scored->map(fn (Enrollment $e) => [
                'credit' => $e->course?->credit ?? 0,
                'score' => $e->total_score,
            ])),
            'pendingCount' => $enrollments->where('score_status', Enrollment::SCORE_SUBMITTED)->count(),
            'semester' => $semester,
            'announcements' => $this->announcements(),
        ]);
    }

    private function announcements()
    {
        return Announcement::visibleTo(auth()->user())
            ->whereNotNull('published_at')
            ->with(['reads' => fn ($q) => $q->where('user_id', auth()->id())])
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_at')
            ->limit(3)
            ->get();
    }
}
