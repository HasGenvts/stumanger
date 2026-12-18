@extends('layouts.app')

@section('title', '教务概览')

@section('content')
    <section class="glass hero">
        <h1>教务概览</h1>
        <p class="sub">{{ $semester->name }} · 课程、选课、成绩与待办一屏看完</p>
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
            <div class="label">本学期开课</div>
            <div class="value">{{ $courseCount }}</div>
            <div class="hint">在「学期 / 开课」中维护</div>
        </div>
        <div class="glass stat">
            <div class="label">选课学生</div>
            <div class="value">{{ $studentCount }}</div>
            <div class="hint">去重后的在册学生</div>
        </div>
        <div class="glass stat">
            <div class="label">平均总评</div>
            <div class="value">{{ $stats['average'] ?? '—' }}</div>
            <div class="hint">已出成绩的加权平均</div>
        </div>
        <div class="glass stat">
            <div class="label">通过率</div>
            <div class="value">{{ $stats['pass_rate'] !== null ? $stats['pass_rate'] . '%' : '—' }}</div>
            <div class="hint">及格线 60 分</div>
        </div>
    </div>

    <div class="split" style="margin-bottom: 22px;">
        <div class="glass card">
            <div class="card-title">
                <h2>分数段分布</h2>
                <a class="btn-link" href="{{ route('admin.stats.index') }}">完整报表</a>
            </div>
            @php($max = max(1, max($stats['distribution'])))
            <div class="chart">
                @foreach($stats['distribution'] as $range => $count)
                    <div class="col">
                        <div class="bar-v" style="height: {{ max(3, round($count / $max * 100)) }}%"><span>{{ $count }}</span></div>
                        <div class="cap">{{ $range }}</div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="glass card">
            <div class="card-title">
                <h2>待发布成绩</h2>
                <span class="chip {{ $pendingPublish->count() ? 'warn' : 'ok' }}">{{ $pendingPublish->count() }} 门待处理</span>
            </div>
            @forelse($pendingPublish as $offering)
                <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;padding:10px 0;border-bottom:1px solid rgba(255,255,255,0.07);">
                    <div>
                        <div>{{ $offering->course?->name }}</div>
                        <div class="muted" style="font-size:12.5px;">{{ $offering->pending_count }} 条待发布</div>
                    </div>
                    <form method="POST" action="{{ route('admin.grades.publish', $offering) }}" novalidate>
                        @csrf
                        <button class="btn btn-sm btn-primary" type="submit">发布</button>
                    </form>
                </div>
            @empty
                <div class="empty">没有待发布的成绩，教师提交后会出现在这里</div>
            @endforelse
        </div>
    </div>

    <div class="split">
        <div class="glass card">
            <div class="card-title">
                <h2>课程表现</h2>
                <a class="btn-link" href="{{ route('admin.scores.index') }}">成绩管理</a>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>课程</th><th>教师</th><th>选课</th><th>平均</th><th>通过率</th></tr></thead>
                    <tbody>
                    @forelse($stats['courses']->take(6) as $row)
                        <tr>
                            <td>{{ $row['course']?->name }}</td>
                            <td class="muted">{{ $row['teacher'] }}</td>
                            <td class="num">{{ $row['enrolled'] }}</td>
                            <td class="num">{{ $row['avg'] ?? '—' }}</td>
                            <td class="num">{{ $row['pass_rate'] !== null ? $row['pass_rate'] . '%' : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty">本学期还没有选课数据</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="glass card">
            <div class="card-title">
                <h2>最近操作</h2>
                <a class="btn-link" href="{{ route('admin.audit.index') }}">审计日志</a>
            </div>
            @forelse($recentAudit as $log)
                <div style="padding:9px 0;border-bottom:1px solid rgba(255,255,255,0.07);font-size:13px;">
                    <span class="chip">{{ $log->actionLabel() }}</span>
                    <div class="muted" style="margin-top:4px;">{{ $log->description }} · {{ $log->created_at?->format('m-d H:i') }}</div>
                </div>
            @empty
                <div class="empty">还没有操作记录</div>
            @endforelse
        </div>
    </div>
@endsection
