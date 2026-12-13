<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', '学生成绩管理系统')</title>
    <link rel="stylesheet" href="{{ asset('css/glass.css') }}?v={{ filemtime(public_path('css/glass.css')) }}">
</head>
<body>
@php($user = auth()->user())
<header class="topbar">
    <div class="brand">学生成绩管理系统<span>Score Manager</span></div>

    <nav class="nav">
        @if($user?->isAdmin())
            <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">概览</a>
            <a href="{{ route('admin.courses.index') }}" class="{{ request()->routeIs('admin.courses.*') ? 'active' : '' }}">课程管理</a>
            <a href="{{ route('admin.scores.index') }}" class="{{ request()->routeIs('admin.scores.*') ? 'active' : '' }}">成绩管理</a>
        @elseif($user?->isTeacher())
            <a href="{{ route('teacher.dashboard') }}" class="{{ request()->routeIs('teacher.dashboard') ? 'active' : '' }}">我的课程</a>
        @else
            <a href="{{ route('student.dashboard') }}" class="{{ request()->routeIs('student.dashboard') ? 'active' : '' }}">我的成绩</a>
            <a href="{{ route('student.courses.index') }}" class="{{ request()->routeIs('student.courses.*') ? 'active' : '' }}">选课</a>
        @endif
    </nav>

    <div class="userbox">
        <span>{{ $user?->name }}</span>
        <span class="badge {{ $user?->role?->slug }}">{{ $user?->role?->name }}</span>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-sm">退出</button>
        </form>
    </div>
</header>

<main class="page">
    @if(session('status'))
        <div class="alert alert-ok">{{ session('status') }}</div>
    @endif

    @if($errors->any())
        <div class="alert alert-err">
            请检查以下问题：
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @yield('content')
</main>

<script>
    /**
     * 二次点击确认：第一次点击把按钮变成"再点一次确认"，4 秒内再点才真正提交。
     * 不使用 window.confirm，避免原生弹窗阻塞页面渲染（远程桌面/内嵌浏览器里尤其明显）。
     */
    window.armConfirm = function (btn) {
        if (!btn) {
            return true;
        }

        if (btn.dataset.armed === '1') {
            btn.dataset.armed = '0';
            return true; // 放行，表单真正提交
        }

        if (btn.dataset.timer) {
            clearTimeout(Number(btn.dataset.timer));
        }

        btn.dataset.armed = '1';
        btn.dataset.original = btn.textContent;
        btn.textContent = btn.dataset.armLabel || '再点一次确认';
        btn.classList.add('is-armed');

        btn.dataset.timer = setTimeout(function () {
            btn.dataset.armed = '0';
            btn.textContent = btn.dataset.original;
            btn.classList.remove('is-armed');
        }, 4000);

        return false;
    };
</script>
</body>
</html>
