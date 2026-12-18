<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicWarning;
use App\Models\Semester;
use App\Services\WarningService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** 学业预警 */
class WarningController extends Controller
{
    public function index(Request $request): View
    {
        $semesters = Semester::orderByDesc('id')->get();
        $semester = $request->filled('semester_id')
            ? $semesters->firstWhere('id', $request->integer('semester_id')) ?? Semester::current()
            : Semester::current();

        return view('admin.ops.warnings', [
            'semesters' => $semesters,
            'semester' => $semester,
            'types' => AcademicWarning::TYPES,
            'warnings' => AcademicWarning::with(['user.major', 'semester'])
                ->when($request->boolean('open'), fn ($q) => $q->whereNull('resolved_at'))
                ->orderByDesc('id')
                ->paginate(20)
                ->withQueryString(),
            'openCount' => AcademicWarning::whereNull('resolved_at')->count(),
            'lines' => [
                'failed' => WarningService::FAILED_CREDIT_LINE,
                'gpa' => WarningService::GPA_LINE,
                'gap' => WarningService::GAP_LINE,
            ],
        ]);
    }

    public function scan(Semester $semester, WarningService $service): RedirectResponse
    {
        $result = $service->scan($semester);

        return back()->with('status', "扫描完成：命中 {$result['students']} 名学生，当前未解除预警 {$result['created']} 条");
    }

    public function resolve(AcademicWarning $warning, WarningService $service): RedirectResponse
    {
        $service->resolve($warning);

        return back()->with('status', '预警已解除');
    }
}
