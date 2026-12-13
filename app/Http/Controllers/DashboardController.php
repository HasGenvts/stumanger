<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Enrollment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        return redirect()->to($request->user()->homeRoute());
    }

    public function admin(): View
    {
        return view('dashboards.admin', [
            'courseCount' => Course::count(),
            'studentCount' => Enrollment::distinct('student_id')->count('student_id'),
            'teacherCount' => Course::whereNotNull('teacher_id')->distinct('teacher_id')->count('teacher_id'),
            'averageScore' => round((float) Enrollment::avg('total_score'), 1),
            'recentEnrollments' => Enrollment::with(['course', 'student'])->latest()->limit(6)->get(),
        ]);
    }

    public function teacher(Request $request): View
    {
        $courses = $request->user()->coursesTaught()
            ->withCount('enrollments')
            ->with('weights')
            ->orderBy('name')
            ->get();

        return view('dashboards.teacher', compact('courses'));
    }

    public function student(Request $request): View
    {
        $enrollments = $request->user()->enrollments()
            ->with(['course.teacher', 'course.weights'])
            ->get();

        $average = $enrollments->whereNotNull('total_score')->avg('total_score');

        return view('dashboards.student', [
            'enrollments' => $enrollments,
            'average' => $average !== null ? round($average, 1) : null,
        ]);
    }
}
