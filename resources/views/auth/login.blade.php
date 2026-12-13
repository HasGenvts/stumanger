@extends('layouts.guest')

@section('title', '登录 · 学生成绩管理系统')

@section('content')
    <h1>学生成绩管理系统</h1>
    <p class="sub">使用你的账号登录，系统会按角色进入对应工作台</p>

    @if($errors->any())
        <div class="alert alert-err">{{ $errors->first() }}</div>
    @endif

    <form novalidate class="form" method="POST" action="{{ route('login.attempt') }}">
        @csrf

        <div class="field">
            <label for="username">账号</label>
            <input class="input" id="username" name="username" type="text"
                   value="{{ old('username') }}" placeholder="用户名" required autofocus>
        </div>

        <div class="field">
            <label for="password">密码</label>
            <input class="input" id="password" name="password" type="password"
                   placeholder="密码" required>
        </div>

        <div class="field" style="grid-auto-flow: column; justify-content: start; align-items: center; gap: 10px;">
            <input type="checkbox" id="remember" name="remember" value="1">
            <label for="remember" style="margin: 0;">记住本次登录</label>
        </div>

        <button class="btn btn-primary" type="submit">登 录</button>
    </form>

    <p class="auth-foot">还没有账号？<a href="{{ route('register') }}">注册学生账号</a></p>

    <div class="demo-box">
        演示账号（密码统一为 <code>admin</code>）：<br>
        管理员 <code>admin</code> · 教师 <code>tea1</code> · 学生 <code>stu1</code>
    </div>
@endsection
