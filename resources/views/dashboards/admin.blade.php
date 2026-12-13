@extends('layouts.app')

@section('title', '管理员概览')

@section('content')
    <section class="glass hero">
        <h1>教务管理概览</h1>
        <p class="sub">课程、教师与成绩的整体情况，一步进入各项管理</p>
    </section>

    <div class="grid grid-3" style="margin-bottom: 22px;">
        <div class="glass stat">
            <div class="label">课程总数</div>
            <div class="value">{{ $courseCount }}</div>
            <div class="hint">在「课程管理」中维护</div>
        </div>
        <div class="glass stat">
            <div class="label">选课学生</div>
            <div class="value">{{ $studentCount }}</div>
            <div class="hint">已产生选课记录的学生数</div>
        </div>
        <div class="glass stat">
            <div class="label">授课教师</div>
            <div class="value">{{ $teacherCount }}</div>
            <div class="hint">当前有课程在授的教师</div>
        </div>
    </div>

    <div class="grid grid-2">
        <div class="glass card">
            <div class="card-title">
                <h2>成绩概况</h2>
                <span class="badge">自动加权</span>
            </div>
            <div class="value" style="font-size: 44px; font-weight: 600; letter-spacing: -0.03em;">
                {{ $averageScore ?: '—' }}
            </div>
            <p class="muted" style="margin-top: 8px;">全部已录入成绩的平均总评（按各课程权重计算）</p>
            <div class="bar" style="margin-top: 18px;"><span style="width: {{ min(100, $averageScore ?: 0) }}%"></span></div>
        </div>

        <div class="glass card">
            <div class="card-title">
                <h2>快捷操作</h2>
            </div>
            <div style="display: flex; flex-direction: column; gap: 12px;">
                <a class="btn" href="{{ route('admin.courses.create') }}">＋ 新增课程</a>
                <a class="btn" href="{{ route('admin.scores.index') }}">查看全部成绩</a>
                <a class="btn" href="{{ route('admin.courses.index') }}">课程与权重设置</a>
            </div>
        </div>
    </div>

    <div class="glass card" style="margin-top: 22px;">
        <div class="card-title">
            <h2>最近的选课记录</h2>
            <a class="btn-link" href="{{ route('admin.scores.index') }}">查看全部</a>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr><th>学生</th><th>学号</th><th>课程</th><th>总评</th><th>时间</th></tr>
                </thead>
                <tbody>
                @forelse($recentEnrollments as $item)
                    <tr>
                        <td>{{ $item->student?->name }}</td>
                        <td class="num muted">{{ $item->student?->student_no ?: '—' }}</td>
                        <td>{{ $item->course?->name }}</td>
                        <td class="num {{ $item->total_score !== null ? 'total' : 'muted' }}">
                            {{ $item->total_score !== null ? $item->total_score : '未录入' }}
                        </td>
                        <td class="muted">{{ $item->created_at?->format('m-d H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muted">还没有选课记录</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
