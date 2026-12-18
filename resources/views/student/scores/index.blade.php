@extends('layouts.app')

@section('title', '成绩单')

@section('content')
    <section class="glass hero">
        <h1>成绩单</h1>
        <p class="sub">按学期查看已发布成绩，GPA 与学分自动折算（4.0 制）</p>
    </section>

    <div class="tabs">
        @foreach($semesters as $item)
            <a class="{{ $item->id === $semester->id ? 'active' : '' }}"
               href="{{ route('student.scores.index', ['semester_id' => $item->id]) }}">
                {{ $item->name }}@if($item->isArchived())（已归档）@endif
            </a>
        @endforeach
    </div>

    <div class="grid grid-4" style="margin-bottom:22px;">
        <div class="glass stat">
            <div class="label">学分绩点 GPA</div>
            <div class="value">{{ $summary['gpa'] ?? '—' }}</div>
            <div class="hint">4.0 制 · 学分加权</div>
        </div>
        <div class="glass stat">
            <div class="label">已获学分</div>
            <div class="value">{{ $summary['credits'] }}</div>
            <div class="hint">已发布总评的学分合计</div>
        </div>
        <div class="glass stat">
            <div class="label">及格学分</div>
            <div class="value">{{ $summary['passed_credits'] }}</div>
            <div class="hint">60 分及以上</div>
        </div>
        <div class="glass stat">
            <div class="label">平均总评</div>
            <div class="value">{{ $summary['average'] ?? '—' }}</div>
            <div class="hint">{{ $summary['failed'] }} 门不及格</div>
        </div>
    </div>

    <div class="toolbar">
        <a class="btn btn-sm" href="{{ route('exports.transcript', auth()->user()) }}">下载成绩单 PDF</a>
        <a class="btn btn-sm" href="{{ route('timetable.index') }}">看课表</a>
        @if($pending || $draft)
            <span class="chip warn">有 {{ $pending + $draft }} 门成绩还没发布</span>
        @endif
    </div>

    <div class="glass card">
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr><th>课程</th><th>教师</th><th>学分</th><th>平时</th><th>期中</th><th>实验</th><th>期末</th><th>总评</th><th>绩点</th><th>等级</th></tr>
                </thead>
                <tbody>
                @forelse($published as $item)
                    <tr>
                        <td>{{ $item->course?->name }}
                            {!! $item->score_note ? ' <span class="chip warn">' . (\App\Models\Enrollment::scoreNotes()[$item->score_note] ?? '') . '</span>' : '' !!}
                            @if($item->attempt_type !== 'normal') <span class="chip">{{ $item->attemptLabel() }}</span> @endif
                        </td>
                        <td class="muted">{{ $item->course?->teacher?->name ?: '待安排' }}</td>
                        <td class="num">{{ $item->course?->credit }}</td>
                        <td class="num">{{ $item->usual_score ?? '—' }}</td>
                        <td class="num">{{ $item->midterm_score ?? '—' }}</td>
                        <td class="num">{{ $item->lab_score ?? '—' }}</td>
                        <td class="num">{{ $item->final_score ?? '—' }}</td>
                        <td class="num {{ $item->total_score !== null ? 'total' : 'muted' }}">{{ $item->total_score ?? '—' }}</td>
                        <td class="num">{{ \App\Support\GradePoint::point($item->total_score) ?? '—' }}</td>
                        <td>
                            <span class="chip {{ \App\Support\GradePoint::passed($item->total_score) ? 'ok' : 'danger' }}">
                                {{ \App\Support\GradePoint::label($item->total_score) }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="empty">这个学期还没有已发布的成绩</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
