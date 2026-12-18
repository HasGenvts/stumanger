@extends('layouts.guest')

@section('title', '注册 · 学生成绩管理系统')

@section('content')
    <h1>注册学生账号</h1>
    <p class="sub">自助注册的账号一律为学生角色</p>

    @if($errors->any())
        <div class="alert alert-err">
            <ul style="margin:0;padding-left:18px;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form novalidate class="form" method="POST" action="{{ route('register.store') }}">
        @csrf

        <div class="field">
            <label for="username">登录账号</label>
            <input class="input" id="username" name="username" type="text" value="{{ old('username') }}"
                   placeholder="3-64 位，字母数字或下划线" required autofocus>
        </div>

        <div class="field">
            <label for="name">姓名</label>
            <input class="input" id="name" name="name" type="text" value="{{ old('name') }}" placeholder="真实姓名" required>
        </div>

        <div class="field">
            <label for="student_no">学号</label>
            <input class="input" id="student_no" name="student_no" type="text" value="{{ old('student_no') }}" placeholder="如 1004" required>
        </div>

        <div class="field">
            <label for="class_name">班级（可选）</label>
            <input class="input" id="class_name" name="class_name" type="text" value="{{ old('class_name') }}" placeholder="如 软件工程2班">
        </div>

        <div class="field">
            <label for="password">密码</label>
            <input class="input" id="password" name="password" type="password" placeholder="至少 8 位" required>
        </div>

        <div class="field">
            <label for="password_confirmation">确认密码</label>
            <input class="input" id="password_confirmation" name="password_confirmation" type="password" placeholder="再输一次" required>
        </div>

        <button class="btn btn-primary" type="submit">注册并登录</button>
    </form>

    <p class="auth-foot">已经有账号？<a href="{{ route('login') }}">返回登录</a></p>
@endsection
