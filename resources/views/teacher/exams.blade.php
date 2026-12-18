@extends('layouts.app')

@section('title', '监考安排')

@section('content')
    <section class="glass hero">
        <h1>监考与考试安排</h1>
        <p class="sub">{{ $semester?->name }} · 我教的课程考试 + 我被安排的监考</p>
    </section>

    @if($conflicts->isNotEmpty())
        <div class="glass card" style="margin-bottom:12px">
            @foreach($conflicts as $issue)<div class="chip danger" style="margin:4px 0">{{ $issue }}</div>@endforeach
        </div>
    @endif

    <div class="glass card">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>日期</th><th>时段</th><th>课程</th><th>考场</th><th>监考</th><th>备注</th></tr></thead>
                <tbody>
                @forelse($exams as $exam)
                    <tr>
                        <td>{{ $exam->exam_date?->format('Y-m-d') }}</td>
                        <td>{{ $exam->starts_at }}–{{ $exam->ends_at }}</td>
                        <td>{{ $exam->offering?->course?->name }}</td>
                        <td>{{ $exam->room?->label() ?: '—' }}</td>
                        <td>{{ $exam->invigilator?->name ?: '—' }}</td>
                        <td class="muted">{{ $exam->note ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted">还没有考试安排</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
