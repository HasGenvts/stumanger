<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', '学生成绩管理系统')</title>
    <link rel="stylesheet" href="{{ asset('css/glass.css') }}?v={{ filemtime(public_path('css/glass.css')) }}">
    @if (file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css'])
    @endif
</head>
<body>
@php($user = auth()->user())
{{-- 未读公告角标每个请求都会算一次，30 秒内按用户复用结果 --}}
@php($unread = $user ? \Illuminate\Support\Facades\Cache::remember('ann:unread:' . $user->id, 30, fn () => \App\Models\Announcement::visibleTo($user)->whereNotNull('published_at')
        ->whereDoesntHave('reads', fn ($q) => $q->where('user_id', $user->id))->count()) : 0)
<header class="topbar">
    <div class="brand">学生成绩管理系统<span>Score Manager</span></div>

    <nav class="nav">
        @if($user?->isAdmin())
            <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">概览</a>
            <a href="{{ route('admin.courses.index') }}" class="{{ request()->routeIs('admin.courses.*') ? 'active' : '' }}">课程</a>
            <a href="{{ route('admin.semesters.index') }}" class="{{ request()->routeIs('admin.semesters.*', 'admin.offerings.*') ? 'active' : '' }}">学期 / 开课</a>
            <a href="{{ route('admin.scores.index') }}" class="{{ request()->routeIs('admin.scores.*') ? 'active' : '' }}">成绩</a>
            <a href="{{ route('admin.stats.index') }}" class="{{ request()->routeIs('admin.stats.*') ? 'active' : '' }}">统计</a>
            <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? 'active' : '' }}">账号</a>
            <a href="{{ route('admin.announcements.index') }}" class="{{ request()->routeIs('admin.announcements.*') ? 'active' : '' }}">公告</a>
            <a href="{{ route('admin.audit.index') }}" class="{{ request()->routeIs('admin.audit.*') ? 'active' : '' }}">审计</a>
            <a href="{{ route('admin.trash.index') }}" class="{{ request()->routeIs('admin.trash.*') ? 'active' : '' }}">回收站</a>
            <a href="{{ route('admin.roles.index') }}" class="{{ request()->routeIs('admin.roles.*') ? 'active' : '' }}">权限</a>
            <a href="{{ route('admin.ops.index') }}" class="{{ request()->routeIs('admin.org.*', 'admin.status.*', 'admin.rounds.*', 'admin.approvals.*', 'admin.changes.*', 'admin.rooms.*', 'admin.exams.*', 'admin.appeals.*', 'admin.gpa.*', 'admin.evaluations.*', 'admin.warnings.*', 'admin.workload.*', 'admin.messages.*', 'admin.tokens.*', 'admin.ops.*') ? 'active' : '' }}">教学运营</a>
        @elseif($user?->isTeacher())
            <a href="{{ route('teacher.dashboard') }}" class="{{ request()->routeIs('teacher.dashboard') ? 'active' : '' }}">我的课程</a>
            <a href="{{ route('teacher.changes.index') }}" class="{{ request()->routeIs('teacher.changes.*') ? 'active' : '' }}">调课</a>
            <a href="{{ route('teacher.exams.index') }}" class="{{ request()->routeIs('teacher.exams.*') ? 'active' : '' }}">监考</a>
            <a href="{{ route('teacher.workload.index') }}" class="{{ request()->routeIs('teacher.workload.*') ? 'active' : '' }}">工作量</a>
            <a href="{{ route('timetable.index') }}" class="{{ request()->routeIs('timetable.*') ? 'active' : '' }}">课表</a>
            <a href="{{ route('announcements.index') }}" class="{{ request()->routeIs('announcements.*') ? 'active' : '' }}">公告{!! $unread ? ' <span class="chip warn">' . $unread . '</span>' : '' !!}</a>
        @else
            <a href="{{ route('student.dashboard') }}" class="{{ request()->routeIs('student.dashboard') ? 'active' : '' }}">我的成绩</a>
            <a href="{{ route('student.courses.index') }}" class="{{ request()->routeIs('student.courses.*') ? 'active' : '' }}">选课</a>
            <a href="{{ route('student.scores.index') }}" class="{{ request()->routeIs('student.scores.*') ? 'active' : '' }}">成绩单</a>
            <a href="{{ route('student.evaluations.index') }}" class="{{ request()->routeIs('student.evaluations.*') ? 'active' : '' }}">评教</a>
            <a href="{{ route('student.appeals.index') }}" class="{{ request()->routeIs('student.appeals.*') ? 'active' : '' }}">复核</a>
            <a href="{{ route('student.status.index') }}" class="{{ request()->routeIs('student.status.*') ? 'active' : '' }}">学籍</a>
            <a href="{{ route('student.messages.index') }}" class="{{ request()->routeIs('student.messages.*') ? 'active' : '' }}">消息{!! ($msg = \App\Models\Message::where('user_id', $user?->id)->whereNull('read_at')->count()) ? ' <span class="chip warn">' . $msg . '</span>' : '' !!}</a>
            <a href="{{ route('timetable.index') }}" class="{{ request()->routeIs('timetable.*') ? 'active' : '' }}">课表</a>
            <a href="{{ route('announcements.index') }}" class="{{ request()->routeIs('announcements.*') ? 'active' : '' }}">公告{!! $unread ? ' <span class="chip warn">' . $unread . '</span>' : '' !!}</a>
        @endif
    </nav>

    <div class="userbox">
        <a class="btn btn-sm" href="{{ route('profile.edit') }}">{{ $user?->name }}</a>
        @if($user?->role?->name !== $user?->name)
            <span class="badge {{ $user?->role?->slug }}">{{ $user?->role?->name }}</span>
        @endif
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

    @if(session('error'))
        <div class="alert alert-err">{{ session('error') }}</div>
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
@stack('scripts')
</body>
</html>
