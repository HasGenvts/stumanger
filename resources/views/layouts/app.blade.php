<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', '学生成绩管理系统')</title>
    <link rel="stylesheet" href="{{ asset('css/glass.css') }}">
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
</body>
</html>
