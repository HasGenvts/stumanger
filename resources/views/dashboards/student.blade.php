@extends('layouts.app')

@section('title', '我的成绩')

@section('content')
    <section class="glass hero">
        <h1>我的成绩</h1>
        <p class="sub">{{ $semester->name }} · 只有教务发布后的成绩才会显示在这里</p>
    </section>

    @foreach($announcements as $announcement)
        <div class="banner {{ $announcement->is_pinned ? 'pinned' : '' }}">
            <div class="chip {{ $announcement->is_pinned ? 'warn' : 'info' }}">{{ $announcement->is_pinned ? '置顶' : '公告' }}</div>
            <div>
                <div class="bt">{{ $announcement->title }}</div>
                <div class="bb">{{ \Illuminate\Support\Str::limit($announcement->body, 120) }}</div>
            </div>
        </div>
    @endforeach

    <div class="grid grid-4" style="margin-bottom: 22px;">
        <div class="glass stat">
            <div class="label">已选课程</div>
            <div class="value">{{ $enrollments->count() }}</div>
            <div class="hint">本学期在选课程</div>
        </div>
        <div class="glass stat">
            <div class="label">平均总评</div>
            <div class="value">{{ $average ?? '—' }}</div>
            <div class="hint">仅统计已发布成绩</div>
        </div>
        <div class="glass stat">
            <div class="label">绩点 GPA</div>
            <div class="value">{{ $gpa ?? '—' }}</div>
            <div class="hint">4.0 制 · 学分加权</div>
        </div>
        <div class="glass stat">
            <div class="label">待发布</div>
            <div class="value">{{ $pendingCount }}</div>
            <div class="hint">教师已提交，等教务发布</div>
        </div>
    </div>

    <div class="glass card">
        <div class="card-title">
            <h2>已发布成绩</h2>
            <div style="display:flex;gap:10px;">
                <a class="btn btn-sm" href="{{ route('student.scores.index') }}">成绩单 / GPA</a>
                <a class="btn btn-sm btn-primary" href="{{ route('student.courses.index') }}">去选课</a>
            </div>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr><th>课程</th><th>教师</th><th>学分</th><th>平时</th><th>期中</th><th>实验</th><th>期末</th><th>总评</th><th style="min-width:110px;">掌握度</th></tr>
                </thead>
                <tbody>
                @forelse($published as $item)
                    <tr>
                        <td>{{ $item->course?->name }} {!! $item->score_note ? ' <span class="chip warn">' . (\App\Models\Enrollment::scoreNotes()[$item->score_note] ?? '') . '</span>' : '' !!}</td>
                        <td class="muted">{{ $item->course?->teacher?->name ?: '待安排' }}</td>
                        <td class="num">{{ $item->course?->credit }}</td>
                        <td class="num">{{ $item->usual_score ?? '—' }}</td>
                        <td class="num">{{ $item->midterm_score ?? '—' }}</td>
                        <td class="num">{{ $item->lab_score ?? '—' }}</td>
                        <td class="num">{{ $item->final_score ?? '—' }}</td>
                        <td class="num {{ $item->total_score !== null ? 'total' : 'muted' }}">{{ $item->total_score ?? '—' }}</td>
                        <td>
                            <div class="bar"><span style="width: {{ $item->total_score !== null ? min(100, $item->total_score) : 0 }}%"></span></div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="empty">还没有已发布的成绩{{ $enrollments->count() ? '，已选课程的分数等教务发布中' : '，先去选课吧' }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
