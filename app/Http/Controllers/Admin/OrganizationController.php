<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Major;
use App\Models\Program;
use App\Models\ProgramRule;
use App\Models\School;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** 组织维度与培养方案 */
class OrganizationController extends Controller
{
    public function index(): View
    {
        return view('admin.ops.organization', [
            'schools' => School::with('departments.majors')->get(),
            'majors' => Major::with('department.school')->get(),
            'programs' => Program::with('major', 'rules')->orderByDesc('grade_year')->get(),
            'categories' => Program::CATEGORIES,
            'counts' => [
                'students' => User::whereHas('role', fn ($q) => $q->where('slug', 'student'))->count(),
                'majors' => Major::count(),
                'programs' => Program::count(),
            ],
        ]);
    }

    public function storeSchool(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:80'], 'code' => ['required', 'string', 'max:20', 'unique:schools,code']]);
        $school = School::create($data);
        Audit::record('org.school', $school, '新建学校：' . $school->name);

        return back()->with('status', '学校已创建');
    }

    public function storeDepartment(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'school_id' => ['required', 'exists:schools,id'],
            'name' => ['required', 'string', 'max:80'],
            'code' => ['required', 'string', 'max:20'],
        ]);
        $dept = Department::create($data);
        Audit::record('org.department', $dept, '新建院系：' . $dept->name);

        return back()->with('status', '院系已创建');
    }

    public function storeMajor(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'department_id' => ['required', 'exists:departments,id'],
            'name' => ['required', 'string', 'max:80'],
            'code' => ['required', 'string', 'max:20'],
            'duration_years' => ['nullable', 'integer', 'between:2,8'],
        ]);
        $major = Major::create($data + ['duration_years' => 4]);
        Audit::record('org.major', $major, '新建专业：' . $major->name);

        return back()->with('status', '专业已创建');
    }

    public function storeProgram(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'major_id' => ['required', 'exists:majors,id'],
            'grade_year' => ['required', 'integer', 'between:2000,2100'],
            'name' => ['required', 'string', 'max:80'],
            'total_credits' => ['required', 'numeric', 'between:10,300'],
            'version' => ['nullable', 'string', 'max:20'],
            'rules' => ['nullable', 'array'],
            'rules.*' => ['nullable', 'numeric', 'min:0', 'max:200'],
        ]);

        $program = Program::create([
            'major_id' => $data['major_id'],
            'grade_year' => $data['grade_year'],
            'name' => $data['name'],
            'total_credits' => $data['total_credits'],
            'version' => $data['version'] ?? 'v1',
            'is_active' => true,
        ]);

        foreach (Program::CATEGORIES as $category) {
            $value = $data['rules'][$category] ?? 0;
            ProgramRule::create(['program_id' => $program->id, 'category' => $category, 'min_credits' => $value ?: 0]);
        }

        Audit::record('org.program', $program, '新建培养方案：' . $program->name);

        return back()->with('status', '培养方案已创建，可在下方补齐毕业学分要求');
    }

    public function updateProgram(Request $request, Program $program): RedirectResponse
    {
        $data = $request->validate([
            'total_credits' => ['required', 'numeric', 'between:10,300'],
            'rules' => ['required', 'array'],
            'rules.*' => ['required', 'numeric', 'min:0', 'max:200'],
        ]);

        $program->update(['total_credits' => $data['total_credits']]);

        foreach ($data['rules'] as $category => $min) {
            ProgramRule::updateOrCreate(
                ['program_id' => $program->id, 'category' => $category],
                ['min_credits' => $min],
            );
        }

        Audit::record('org.program.update', $program, '调整培养方案：' . $program->name);

        return back()->with('status', '培养方案已更新');
    }
}
