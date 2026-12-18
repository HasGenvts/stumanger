<?php

namespace App\Http\Controllers;

use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'password.min' => '新密码至少 8 位',
            'password.letters' => '新密码要包含字母',
            'password.numbers' => '新密码要包含数字',
            'password.confirmed' => '两次输入的新密码不一致',
        ], [
            'current_password' => '当前密码',
            'password' => '新密码',
        ]);

        if (! Hash::check($data['current_password'], $request->user()->password)) {
            throw ValidationException::withMessages(['current_password' => '当前密码不正确']);
        }

        if (Hash::check($data['password'], $request->user()->password)) {
            throw ValidationException::withMessages(['password' => '新密码不能和原密码相同']);
        }

        $request->user()->update([
            'password' => $data['password'],
            'must_change_password' => false,
        ]);

        $request->session()->regenerate();
        Audit::record('password.changed', $request->user(), '修改了自己的登录密码');

        return redirect()->route('profile.edit')->with('status', '密码已更新，下次请用新密码登录');
    }
}
