@extends('layouts.app')

@section('title', '课表')

@section('content')
    <section class="glass hero">
        <h1>我的课表</h1>
        <p class="sub">{{ $semester->name }} · 按排课自动生成，可以导出到手机日历</p>
    </section>

    <div class="toolbar">
        <a class="btn btn-sm btn-primary" href="{{ route('timetable.ics') }}">导出 .ics 日历</a>
        <span class="chip">{{ $offerings->count() }} 门课</span>
        @if($offerings->whereNull('schedule')->isNotEmpty())
            <span class="chip warn">{{ $offerings->whereNull('schedule')->count() }} 门还没排课</span>
        @endif
    </div>

    <div class="glass card" style="overflow-x:auto;">
        <table class="timetable">
            <thead>
            <tr>
                <th style="width:64px;"></th>
                @foreach($days as $day)
                    <th>{{ $day }}</th>
                @endforeach
            </tr>
            </thead>
            <tbody>
            @for($period = 1; $period <= $periods; $period++)
                <tr>
                    <td class="period">第 {{ $period }} 节<br>{{ \App\Services\TimetableService::periodTime($period) }}</td>
                    @foreach($days as $index => $day)
                        @php($items = $cells[$index][$period] ?? [])
                        <td>
                            <div class="cell {{ $items ? 'filled' : '' }}">
                                @forelse($items as $item)
                                    <div class="cn">{{ $item['name'] }}</div>
                                    <div class="cm">{{ $item['teacher'] }}{{ $item['room'] ? ' · ' . $item['room'] : '' }}</div>
                                @empty
                                    <div class="muted" style="font-size:11px;opacity:.35;">—</div>
                                @endforelse
                            </div>
                        </td>
                    @endforeach
                </tr>
            @endfor
            </tbody>
        </table>
    </div>

    @if($offerings->isNotEmpty())
        <div class="glass card" style="margin-top:18px;">
            <div class="card-title"><h2>本学期课程</h2></div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>课程</th><th>教师</th><th>排课</th><th>学分</th></tr></thead>
                    <tbody>
                    @foreach($offerings as $offering)
                        <tr>
                            <td>{{ $offering->course?->name }}</td>
                            <td class="muted">{{ $offering->teacher?->name ?: '待安排' }}</td>
                            <td class="muted">{{ \App\Support\ScheduleParser::label($offering->schedule) }}</td>
                            <td class="num">{{ $offering->course?->credit }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
