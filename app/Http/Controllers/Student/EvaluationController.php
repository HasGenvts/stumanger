<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\CourseOffering;
use App\Models\Evaluation;
use App\Models\Semester;
use App\Services\EvaluationService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** 学生：评教 */
class EvaluationController extends Controller
{
    public function index(Request $request, EvaluationService $service): View
    {
        $semester = Semester::current();
        $student = $request->user();

        return view('student.evaluations', [
            'semester' => $semester,
            'window' => $service->window($semester),
            'isOpen' => $service->isOpen($semester),
            'pending' => $service->pendingOfferings($student, $semester),
            'done' => Evaluation::where('student_id', $student->id)->with('offering.course')->get(),
            'questions' => Evaluation::QUESTIONS,
        ]);
    }

    public function store(Request $request, CourseOffering $offering, EvaluationService $service): RedirectResponse
    {
        $semester = Semester::current();

        if (! $service->isOpen($semester)) {
            return back()->with('error', '当前不在评教开放时间内');
        }

        $data = $request->validate([
            'scores' => ['required', 'array'],
            'comment' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $service->submit($request->user(), $offering, $data['scores'], $data['comment'] ?? null);
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }

        return back()->with('status', '评教已提交，感谢反馈（匿名）');
    }
}
