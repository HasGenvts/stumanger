@extends('layouts.app')

@section('title', '个人中心')

@section('content')
    <section class="glass hero">
        <h1>个人中心</h1>
        <p class="sub">{{ $user->name }} · {{ $user->username }}{{ $user->student_no ? ' · 学号 ' . $user->student_no : '' }}</p>
    </section>

    <div class="glass card">
        <h2 class="section-title">修改密码</h2>
        <p class="muted">修改后当前会话会重新签发，其他设备需要重新登录。</p>

        <form novalidate method="POST" action="{{ route('profile.password') }}" class="form">
            @csrf
            @method('PUT')

            <div class="field">
                <label for="current_password">当前密码</label>
                <input class="input" id="current_password" name="current_password" type="password" required>
            </div>

            <div class="field">
                <label for="password">新密码</label>
                <input class="input" id="password" name="password" type="password" minlength="8" required>
                <p class="muted">至少 8 位</p>
            </div>

            <div class="field">
                <label for="password_confirmation">确认新密码</label>
                <input class="input" id="password_confirmation" name="password_confirmation" type="password" required>
            </div>

            <div class="form-actions">
                <button class="btn btn-primary" type="submit">保存新密码</button>
            </div>
        </form>
    </div>
@endsection
