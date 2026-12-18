<?php

namespace App\Http\Controllers\Admin;

use App\Actions\CopySemesterOfferings;
use App\Http\Controllers\Controller;
use App\Models\Semester;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SemesterController extends Controller
{
    public function index(Request $request): View
    {
        $semesters = Semester::withCount('offerings')->orderByDesc('id')->get();
        $selected = $request->filled('semester_id')
            ? $semesters->firstWhere('id', $request->integer('semester_id')) ?? Semester::current()
            : Semester::current();

        $offerings = $selected->offerings()
            ->with(['course', 'teacher'])
            ->withCount('activeEnrollments')
            ->get()
            ->sortBy(fn ($offering) => $offering->course?->name)
            ->values();

        return view('admin.semesters.index', [
            'semesters' => $semesters,
            'selected' => $selected,
            'offerings' => $offerings,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:64', 'unique:semesters,name'],
            'starts_on' => ['nullable', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'is_current' => ['nullable', 'boolean'],
        ], [], [
            'name' => '学期名称',
        ]);

        if ($request->boolean('is_current')) {
            Semester::query()->update(['is_current' => false]);
        }

        $semester = Semester::create($data);

        Audit::record('semester.created', $semester, '新建学期：' . $semester->name);

        return redirect()->route('admin.semesters.index', ['semester_id' => $semester->id])
            ->with('status', '学期「' . $semester->name . '」已创建');
    }

    public function setCurrent(Semester $semester): RedirectResponse
    {
        if ($semester->isArchived()) {
            return back()->with('error', '已归档的学期不能设为当前学期');
        }

        Semester::query()->update(['is_current' => false]);
        $semester->update(['is_current' => true]);

        Audit::record('semester.current', $semester, '切换当前学期：' . $semester->name);

        return back()->with('status', '当前学期已切换为「' . $semester->name . '」');
    }

    public function archive(Semester $semester): RedirectResponse
    {
        $openCount = Semester::where('status', Semester::STATUS_OPEN)->count();

        if ($openCount <= 1) {
            return back()->with('error', '至少要保留一个未归档的学期');
        }

        $semester->archive();
        Audit::record('semester.archived', $semester, '归档学期：' . $semester->name);

        return back()->with('status', '「' . $semester->name . '」已归档，成绩与开课转为只读');
    }

    public function reopen(Semester $semester): RedirectResponse
    {
        $semester->reopen();
        Audit::record('semester.archived', $semester, '取消归档：' . $semester->name);

        return back()->with('status', '「' . $semester->name . '」已恢复为开放状态');
    }

    public function copy(Request $request, Semester $semester, CopySemesterOfferings $action): RedirectResponse
    {
        $data = $request->validate([
            'source_id' => ['required', 'integer', 'exists:semesters,id'],
            'new_name' => ['nullable', 'string', 'max:64', 'unique:semesters,name'],
        ], [], ['source_id' => '源学期']);

        $source = Semester::findOrFail($data['source_id']);

        $target = $semester;

        if ($data['new_name'] ?? null) {
            $target = Semester::create([
                'name' => $data['new_name'],
                'status' => Semester::STATUS_OPEN,
            ]);
        }

        try {
            $count = $action->handle($source, $target, $request->user());
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.semesters.index', ['semester_id' => $target->id])
            ->with('status', "已从「{$source->name}」复制 {$count} 门开课到「{$target->name}」");
    }
}
