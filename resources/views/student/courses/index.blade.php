@extends('layouts.app')

@section('title', '选课')

@section('content')
    <section class="glass hero">
        <h1>选课中心</h1>
        <p class="sub">{{ $semester->name }} · 退选会在截止时间前保留记录，已录入成绩的课程不能自助退选</p>
        <div class="toolbar" style="margin-top:10px;gap:8px;flex-wrap:wrap">
            @if($round)
                <span class="chip ok">{{ $round->phaseLabel() }} · {{ $round->name }}</span>
                <span class="chip info">{{ $round->starts_at?->format('m-d H:i') }} ~ {{ $round->ends_at?->format('m-d H:i') }}</span>
            @else
                <span class="chip warn">当前不在选课轮次内（补退选请关注通知）</span>
            @endif
            <span class="chip">学分 {{ rtrim(rtrim(number_format($creditsUsed, 1), '0'), '.') }} / {{ $creditCap }}</span>
        </div>
    </section>

    <div class="grid grid-3">
        @forelse($offerings as $offering)
            @php($course = $offering->course)
            @php($enrolled = in_array($offering->id, $enrolledOfferingIds, true))
            @php($remaining = $offering->remainingSeats())
            @php($blockReason = $offering->enrollBlockReason())
            @php($conflict = $enrolled ? null : collect($mySchedules)->first(fn ($schedule) => \App\Support\ScheduleParser::conflicts($offering->schedule, $schedule)))
            <div class="glass course-card">
                <div class="head">
                    <div>
                        <div class="name">{{ $course?->name }}</div>
                        <div class="meta">{{ $offering->teacher?->name ?: ($course?->teacher?->name ?: '待安排教师') }}</div>
                    </div>
                    <span class="badge">
                        {{ $offering->active_enrollments_count }} 人{{ $remaining !== null ? ' · 余 ' . $remaining : '' }}
                    </span>
                </div>

                <div class="meta">{{ $course?->description ?: '暂无课程简介' }}</div>
                <div class="meta">
                    {{ $course?->credit ? rtrim(rtrim(number_format($course->credit, 1), '0'), '.') . ' 学分' : '' }}
                    {{ $offering->schedule ? ' · ' . $offering->schedule : '' }}
                </div>

                @if($offering->enroll_end)
                    <div class="meta">选课截止 {{ $offering->enroll_end->format('m-d H:i') }}</div>
                @endif

                @if(! empty($blocked[$offering->id]))
                    <div class="chip danger">先修课未达标：{{ $blocked[$offering->id][0] }}</div>
                @endif

                @if($waitlists->has($offering->id))
                    <div class="chip warn">已在候补队列，退选放出名额后自动递补</div>
                @endif

                <div class="actions">
                    @if($enrolled)
                        <span class="badge student">已选</span>
                        <form novalidate method="POST" action="{{ route('student.courses.unenroll', $course) }}"
                              onsubmit="return armConfirm(this.querySelector('button'));">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-danger" type="submit"
                                    data-arm-label="确认退选？">退选</button>
                        </form>
                    @else
                        <form novalidate method="POST" action="{{ route('student.courses.enroll', $course) }}">
                            @csrf
                            <button class="btn btn-sm btn-primary" type="submit"
                                @disabled($blockReason !== null || $conflict)>
                                @if($blockReason) {{ $blockReason }}
                                @elseif($conflict) 时间冲突
                                @else 选这门课
                                @endif
                            </button>
                        </form>
                        @if($conflict)
                            <span class="chip danger">与已选课程上课时间重叠</span>
                        @endif
                    @endif
                </div>
            </div>
        @empty
            <div class="glass card"><p class="muted">本学期还没有开课</p></div>
        @endforelse
    </div>
@endsection
