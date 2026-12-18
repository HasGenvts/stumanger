<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Support\Audit;
use App\Support\Permissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function index(): View
    {
        $defaults = Permissions::defaults();
        $roles = Role::with('permissionRows')->orderBy('id')->get();

        return view('admin.roles.index', [
            'roles' => $roles,
            'permissions' => Permissions::ALL,
            // 库里没有配置过的角色，按内置默认权限显示勾选，避免看起来「一个权限都没有」
            'effective' => $roles->mapWithKeys(fn (Role $role) => [
                $role->id => $role->permissionKeys() ?: ($defaults[$role->slug] ?? []),
            ]),
        ]);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $data = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'in:' . implode(',', array_keys(Permissions::ALL))],
        ]);

        if ($role->slug === Role::ADMIN) {
            return back()->with('error', '管理员默认拥有全部权限，不能修改');
        }

        $role->syncPermissions($data['permissions'] ?? []);

        Audit::record('roles.updated', $role, '调整角色权限：' . $role->name, [
            'permissions' => $data['permissions'] ?? [],
        ]);

        return back()->with('status', '「' . $role->name . '」的权限已更新');
    }
}
