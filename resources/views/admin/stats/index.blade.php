@extends('layouts.app')

@section('title', '统计报表')

@section('content')
    <section class="glass hero">
        <h1>统计报表</h1>
        <p class="sub">{{ $semester->name }} · 通过率、分数段分布、课程表现与教师工作量</p>
    </section>

    <div class="tabs">
        @foreach($semesters as $item)
            <a class="{{ $item->id === $semester->id ? 'active' : '' }}"
               href="{{ route('admin.stats.index', ['semester_id' => $item->id]) }}">{{ $item->name }}</a>
        @endforeach
    </div>

    <div class="grid grid-4" style="margin-bottom:22px;">
        <div class="glass stat">
            <div class="label">选课人次</div>
            <div class="value">{{ $data['total_enrollments'] }}</div>
            <div class="hint">已出成绩 {{ $data['scored'] }}</div>
        </div>
        <div class="glass stat">
            <div class="label">平均总评</div>
            <div class="value">{{ $data['average'] ?? '—' }}</div>
        </div>
        <div class="glass stat">
            <div class="label">通过率</div>
            <div class="value">{{ $data['pass_rate'] !== null ? $data['pass_rate'] . '%' : '—' }}</div>
            <div class="hint">60 分及以上</div>
        </div>
        <div class="glass stat">
            <div class="label">整体 GPA</div>
            <div class="value">{{ $data['gpa'] ?? '—' }}</div>
            <div class="hint">学分加权 · 4.0 制</div>
        </div>
    </div>

    <div class="glass card" style="margin-bottom:22px;">
        <div class="card-title"><h2>分数段分布</h2></div>
        @php($max = max(1, max($data['distribution'])))
        <div class="chart">
            @foreach($data['distribution'] as $range => $count)
                <div class="col">
                    <div class="bar-v" style="height: {{ max(3, round($count / $max * 100)) }}%"><span>{{ $count }}</span></div>
                    <div class="cap">{{ $range }}</div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="split">
        <div class="glass card">
            <div class="card-title"><h2>课程表现</h2><span class="muted" style="font-size:13px;">按选课人数排序</span></div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>课程</th><th>教师</th><th>选课</th><th>平均</th><th>通过率</th><th>最高 / 最低</th></tr></thead>
                    <tbody>
                    @forelse($data['courses'] as $row)
                        <tr>
                            <td>{{ $row['course']?->name }}</td>
                            <td class="muted">{{ $row['teacher'] }}</td>
                            <td class="num">{{ $row['enrolled'] }}</td>
                            <td class="num">{{ $row['avg'] ?? '—' }}</td>
                            <td>
                                <div class="progress">
                                    <div class="bar"><span style="width: {{ $row['pass_rate'] ?? 0 }}%"></span></div>
                                    <span class="num" style="font-size:12.5px;">{{ $row['pass_rate'] !== null ? $row['pass_rate'] . '%' : '—' }}</span>
                                </div>
                            </td>
                            <td class="num muted">{{ $row['max'] ?? '—' }} / {{ $row['min'] ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty">本学期还没有成绩数据</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="glass card">
            <div class="card-title"><h2>教师工作量</h2></div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>教师</th><th>课程</th><th>学生</th><th>周课时</th><th>学期课时</th></tr></thead>
                    <tbody>
                    @forelse($data['workload'] as $row)
                        <tr>
                            <td>{{ $row['teacher'] }}</td>
                            <td class="num">{{ $row['offerings'] }}</td>
                            <td class="num">{{ $row['students'] }}</td>
                            <td class="num">{{ $row['weekly_periods'] }}</td>
                            <td class="num">{{ $row['semester_periods'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty">还没有开课数据</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <p class="muted" style="font-size:12.5px;margin-top:12px;">课时按排课节次 × 16 周估算，未排课的课程不计入。</p>
        </div>
    </div>
@endsection
