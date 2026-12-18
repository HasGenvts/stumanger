<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EvaluationWindow;
use App\Models\Semester;
use App\Services\EvaluationService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** 评教窗口与结果 */
class EvaluationAdminController extends Controller
{
    public function index(Request $request, EvaluationService $service): View
    {
        $semesters = Semester::orderByDesc('id')->get();
        $semester = $request->filled('semester_id')
            ? $semesters->firstWhere('id', $request->integer('semester_id')) ?? Semester::current()
            : Semester::current();

        return view('admin.ops.evaluations', [
            'semesters' => $semesters,
            'semester' => $semester,
            'windows' => EvaluationWindow::where('semester_id', $semester->id)->orderByDesc('starts_at')->get(),
            'window' => $service->window($semester),
            'summary' => $service->summary($semester),
        ]);
    }

    public function storeWindow(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'semester_id' => ['required', 'exists:semesters,id'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'require_before_scores' => ['nullable', 'boolean'],
        ]);

        $window = EvaluationWindow::create([
            'semester_id' => $data['semester_id'],
            'starts_at' => $data['starts_at'],
            'ends_at' => $data['ends_at'],
            'require_before_scores' => (bool) ($data['require_before_scores'] ?? false),
            'is_open' => true,
        ]);

        Audit::record('evaluation_window.created', $window, '开启评教窗口');

        return back()->with('status', '评教窗口已开启');
    }

    public function toggleWindow(EvaluationWindow $window): RedirectResponse
    {
        $window->update(['is_open' => ! $window->is_open]);
        Audit::record('evaluation_window.toggle', $window, ($window->is_open ? '开放' : '关闭') . '评教窗口');

        return back()->with('status', '评教窗口状态已更新');
    }
}
