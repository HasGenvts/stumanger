<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ImportUsers;
use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $keyword = trim($request->string('q')->toString());
        $roleSlug = $request->string('role')->toString();
        $status = $request->string('status')->toString();

        $users = User::with('role')
            ->when($keyword !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$keyword}%")
                ->orWhere('username', 'like', "%{$keyword}%")
                ->orWhere('student_no', 'like', "%{$keyword}%")))
            ->when($roleSlug !== '', fn ($q) => $q->whereHas('role', fn ($r) => $r->where('slug', $roleSlug)))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($status === 'locked', fn ($q) => $q->where('locked_until', '>', now()))
            ->orderBy('role_id')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'roles' => Role::orderBy('id')->get(),
            'keyword' => $keyword,
            'roleSlug' => $roleSlug,
            'status' => $status,
            'defaultPassword' => ImportUsers::DEFAULT_PASSWORD,
        ]);
    }

    public function create(): View
    {
        return view('admin.users.form', [
            'user' => new User(['is_active' => true]),
            'roles' => Role::orderBy('id')->get(),
            'defaultPassword' => ImportUsers::DEFAULT_PASSWORD,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:64', 'alpha_dash', 'unique:users,username'],
            'name' => ['required', 'string', 'max:64'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'student_no' => ['nullable', 'string', 'max:32', 'unique:users,student_no'],
            'class_name' => ['nullable', 'string', 'max:64'],
            'password' => ['nullable', Password::min(8)->letters()->numbers()],
        ], [], [
            'username' => '账号',
            'name' => '姓名',
            'role_id' => '角色',
            'student_no' => '学号',
            'password' => '初始密码',
        ]);

        $role = Role::find($data['role_id']);

        if ($role?->slug === Role::STUDENT && blank($data['student_no'] ?? null)) {
            return back()->withInput()->withErrors(['student_no' => '学生账号必须填学号']);
        }

        $data['password'] = $data['password'] ?: ImportUsers::DEFAULT_PASSWORD;
        $data['must_change_password'] = true;
        $data['student_no'] = $role?->slug === Role::STUDENT ? $data['student_no'] : null;

        $user = User::create($data);

        Audit::record('user.created', $user, '新建账号：' . $user->username . '（' . $role?->name . '）');

        return redirect()->route('admin.users.index')->with('status', "账号 {$user->username} 已创建，初始密码 " . ($request->filled('password') ? '为设置的密码' : ImportUsers::DEFAULT_PASSWORD) . '，首次登录需改密');
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', [
            'user' => $user,
            'roles' => Role::orderBy('id')->get(),
            'defaultPassword' => ImportUsers::DEFAULT_PASSWORD,
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:64'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'student_no' => ['nullable', 'string', 'max:32', Rule::unique('users', 'student_no')->ignore($user->id)],
            'class_name' => ['nullable', 'string', 'max:64'],
            'is_active' => ['nullable', 'boolean'],
            'password' => ['nullable', Password::min(8)->letters()->numbers()],
        ], [], [
            'name' => '姓名',
            'role_id' => '角色',
            'student_no' => '学号',
            'password' => '重置密码',
        ]);

        $role = Role::find($data['role_id']);

        if ($role?->slug === Role::STUDENT && blank($data['student_no'] ?? null)) {
            return back()->withInput()->withErrors(['student_no' => '学生账号必须填学号']);
        }

        if ($user->id === $request->user()->id && ! $request->boolean('is_active')) {
            return back()->with('error', '不能停用自己的账号');
        }

        $user->fill([
            'name' => $data['name'],
            'role_id' => $data['role_id'],
            'student_no' => $role?->slug === Role::STUDENT ? $data['student_no'] : null,
            'class_name' => $data['class_name'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        if (! empty($data['password'])) {
            $user->password = $data['password'];
            $user->must_change_password = true;
        }

        $user->save();

        Audit::record('user.updated', $user, '修改账号：' . $user->username);

        return redirect()->route('admin.users.index')->with('status', '账号 ' . $user->username . ' 已更新' . (! empty($data['password']) ? '，密码已重置并要求下次登录改密' : ''));
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', '不能删除自己的账号');
        }

        $user->delete();

        Audit::record('user.deleted', $user, '删除账号：' . $user->username . '（已进回收站）');

        return back()->with('status', '账号 ' . $user->username . ' 已移入回收站');
    }

    public function unlock(User $user): RedirectResponse
    {
        $user->forceFill(['failed_attempts' => 0, 'locked_until' => null])->save();

        Audit::record('user.updated', $user, '解除登录锁定：' . $user->username);

        return back()->with('status', '账号 ' . $user->username . ' 的登录锁定已解除');
    }

    public function import(Request $request, ImportUsers $action): RedirectResponse
    {
        $data = $request->validate([
            'rows' => ['required', 'string', 'max:20000'],
        ], [], ['rows' => '账号列表']);

        $result = $action->handle($data['rows'], $request->user());

        $message = "导入完成：新建 {$result['created']} 个账号，初始密码 " . ImportUsers::DEFAULT_PASSWORD . '，首次登录需改密';

        if ($result['skipped'] !== []) {
            $message .= '；跳过 ' . count($result['skipped']) . ' 行：' . implode('；', array_slice($result['skipped'], 0, 5));
        }

        return redirect()->route('admin.users.index')->with($result['created'] > 0 ? 'status' : 'error', $message);
    }
}
