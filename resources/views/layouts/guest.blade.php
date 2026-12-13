<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', '登录 · 学生成绩管理系统')</title>
    <link rel="stylesheet" href="{{ asset('css/glass.css') }}">
</head>
<body>
<div class="auth-shell">
    <div class="glass auth-card">
        <div class="logo">◈</div>
        @yield('content')
    </div>
</div>
</body>
</html>
