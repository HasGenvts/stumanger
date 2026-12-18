<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:64'],
            'password' => ['required', 'string'],
        ]);

        $user = User::withTrashed()->where('username', $credentials['username'])->first();

        // 账号被停用 / 删除：不暴露具体原因之外的系统信息
        if ($user && ! $user->isActive()) {
            Audit::record('login.failed', $user, '停用账号尝试登录', [], $user);

            throw ValidationException::withMessages(['username' => '账号已被停用，请联系教务']);
        }

        if ($user && $user->isLocked()) {
            throw ValidationException::withMessages([
                'username' => '登录失败次数过多，账号已锁定，请 ' . $user->lockRemainingMinutes() . ' 分钟后再试',
            ]);
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            if ($user) {
                $user->registerFailedLogin();
            }

            Audit::record('login.failed', $user, '密码错误：' . $credentials['username'], [], $user);

            throw ValidationException::withMessages(['username' => '账号或密码不正确']);
        }

        $request->session()->regenerate();
        $request->user()->resetLoginSecurity();

        Audit::record('login.succeeded', $request->user(), '登录成功');

        if ($request->user()->must_change_password) {
            return redirect()->route('profile.edit')->with('error', '首次登录请先修改初始密码');
        }

        return redirect()->intended($request->user()->homeRoute());
    }

    public function logout(Request $request): RedirectResponse
    {
        Audit::record('logout', $request->user(), '退出登录');

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
