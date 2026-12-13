<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') · @yield('title') · 学生成绩管理系统</title>
    <link rel="stylesheet" href="{{ asset('css/glass.css') }}?v={{ @filemtime(public_path('css/glass.css')) ?: 1 }}">
</head>
<body>
@php
    $home = route('login');
    if (auth()->check()) {
        $slug = auth()->user()->role?->slug;
        $home = match ($slug) {
            'admin' => route('admin.dashboard'),
            'teacher' => route('teacher.dashboard'),
            default => route('student.dashboard'),
        };
    }
@endphp

<div class="err-wrap">
    <div class="glass err-card">
        <div class="err-code">@yield('code')</div>
        <h1>@yield('title')</h1>
        <p class="sub">@yield('message')</p>

        <div class="err-actions">
            <a class="btn btn-primary" href="{{ $home }}">回到工作台</a>
            <a class="btn" href="javascript:history.length > 1 ? history.back() : location.assign('{{ $home }}')">返回上一页</a>
        </div>
    </div>
</div>
</body>
</html>

<style>
    .err-wrap {
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 24px;
    }

    .err-card {
        max-width: 560px;
        width: 100%;
        padding: 40px 36px;
        text-align: center;
    }

    .err-code {
        font-size: 72px;
        font-weight: 700;
        line-height: 1;
        letter-spacing: 2px;
        background: linear-gradient(120deg, #a5b4fc, #67e8f9);
        -webkit-background-clip: text;
        background-clip: text;
        color: transparent;
        margin-bottom: 12px;
    }

    .err-card h1 {
        font-size: 22px;
        margin: 0 0 10px;
    }

    .err-card .sub {
        color: var(--muted, #9aa4b2);
        font-size: 14px;
        line-height: 1.7;
        margin: 0 0 26px;
    }

    .err-actions {
        display: flex;
        gap: 12px;
        justify-content: center;
        flex-wrap: wrap;
    }
</style>