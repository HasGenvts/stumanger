<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GpaRule;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** 绩点规则版本化：按年级挂不同换算表 */
class GpaRuleController extends Controller
{
    public function index(): View
    {
        return view('admin.ops.gpa', [
            'rules' => GpaRule::orderByDesc('is_active')->orderBy('grade_year')->get(),
            'defaultTable' => GpaRule::defaultTable(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'grade_year' => ['nullable', 'integer', 'between:2000,2100'],
            'scale' => ['required', 'in:4.0,5.0'],
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.min' => ['required', 'numeric', 'between:0,100'],
            'rows.*.point' => ['required', 'numeric', 'between:0,5'],
        ]);

        // 同一换算表只保留一个激活版本，其余置为历史
        if ($data['grade_year']) {
            GpaRule::where('grade_year', $data['grade_year'])->update(['is_active' => false]);
        }

        // table_json 存成 {分数下限: 绩点} 映射，GradeRule 直接按分数倒序匹配
        $table = collect($data['rows'])
            ->mapWithKeys(fn ($row) => [(string) (int) $row['min'] => (float) $row['point']])
            ->sortKeysDesc(SORT_NUMERIC)
            ->all();

        $rule = GpaRule::create([
            'grade_year' => $data['grade_year'] ?? null,
            'scale' => $data['scale'],
            'table_json' => $table,
            'is_active' => true,
        ]);

        Audit::record('gpa_rule.created', $rule, '新建绩点规则：' . ($rule->grade_year ?: '默认'));

        return back()->with('status', '绩点规则已保存并生效');
    }

    public function toggle(GpaRule $gpaRule): RedirectResponse
    {
        $gpaRule->update(['is_active' => ! $gpaRule->is_active]);
        Audit::record('gpa_rule.toggle', $gpaRule, '切换绩点规则状态');

        return back()->with('status', '规则状态已更新');
    }
}
