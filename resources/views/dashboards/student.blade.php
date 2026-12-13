@extends('layouts.app')

@section('title', '我的成绩')

@section('content')
    <section class="glass hero">
        <h1>我的成绩</h1>
        <p class="sub">总评按课程权重自动计算：平时 20% · 期中 20% · 实验 20% · 期末 40%（以课程设置为准）</p>
    </section>

    <div class="grid grid-3" style="margin-bottom: 22px;">
        <div class="glass stat">
            <div class="label">已选课程</div>
            <div class="value">{{ $enrollments->count() }}</div>
        </div>
        <div class="glass stat">
            <div class="label">平均总评</div>
            <div class="value">{{ $average ?? '—' }}</div>
            <div class="hint">仅统计已出成绩的课程</div>
        </div>
        <div class="glass stat">
            <div class="label">待出成绩</div>
            <div class="value">{{ $enrollments->whereNull('total_score')->count() }}</div>
            <div class="hint">教师尚未录入完整成绩</div>
        </div>
    </div>

    <div class="glass card">
        <div class="card-title">
            <h2>成绩明细</h2>
            <a class="btn btn-sm" href="{{ route('student.courses.index') }}">去选课</a>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>课程</th><th>教师</th><th>平时</th><th>期中</th><th>实验</th><th>期末</th><th>总评</th>
                </tr>
                </thead>
                <tbody>
                @forelse($enrollments as $item)
                    <tr>
                        <td>{{ $item->course?->name }}</td>
                        <td class="muted">{{ $item->course?->teacher?->name ?: '待安排' }}</td>
                        <td class="num">{{ $item->usual_score ?? '—' }}</td>
                        <td class="num">{{ $item->midterm_score ?? '—' }}</td>
                        <td class="num">{{ $item->lab_score ?? '—' }}</td>
                        <td class="num">{{ $item->final_score ?? '—' }}</td>
                        <td class="num {{ $item->total_score !== null ? 'total' : 'muted' }}">
                            {{ $item->total_score ?? '未录入' }}
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="muted">还没有选课，去「选课」页面挑一门吧</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
