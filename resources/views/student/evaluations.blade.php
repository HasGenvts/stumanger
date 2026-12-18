@extends('layouts.app')

@section('title', '评教')

@section('content')
    <section class="glass hero">
        <h1>课程评教</h1>
        <p class="sub">{{ $semester?->name }} · 匿名提交，教师与教务只能看到聚合结果与文字建议</p>
        <div class="toolbar" style="margin-top:10px;gap:8px">
            @if($window)
                <span class="chip {{ $isOpen ? 'ok' : 'warn' }}">{{ $window->starts_at?->format('m-d H:i') }} ~ {{ $window->ends_at?->format('m-d H:i') }} · {{ $isOpen ? '开放中' : '未开放' }}</span>
            @else
                <span class="chip warn">本学期还没有开评教窗口</span>
            @endif
            <span class="chip">待评 {{ $pending->count() }} 门 · 已评 {{ $done->count() }} 门</span>
        </div>
    </section>

    <div class="grid grid-2">
        @forelse($pending as $offering)
            <div class="glass course-card">
                <div class="head">
                    <div class="name">{{ $offering->course?->name }}</div>
                    <span class="chip warn">待评教</span>
                </div>
                <div class="meta">{{ $offering->teacher?->name }} · {{ $offering->schedule }}</div>
                <form class="form" method="POST" action="{{ route('student.evaluations.store', $offering) }}">
                    @csrf
                    @foreach($questions as $key => $label)
                        <div class="field"><label>{{ $label }}</label>
                            <div class="seg">
                                @for($i = 1; $i <= 5; $i++)
                                    <label><input type="radio" name="scores[{{ $key }}]" value="{{ $i }}" @checked($i === 4)>{{ $i }} 分</label>
                                @endfor
                            </div>
                        </div>
                    @endforeach
                    <div class="field"><label>文字建议（可选，匿名）</label><textarea class="input" name="comment" rows="2" maxlength="500"></textarea></div>
                    <div class="form-actions">
                        <button class="btn btn-primary" @disabled(! $isOpen)>提交评教</button>
                    </div>
                </form>
            </div>
        @empty
            <div class="glass card"><div class="empty">本学期的课都评完了，感谢反馈</div></div>
        @endforelse
    </div>

    @if($done->isNotEmpty())
        <div class="glass card" style="margin-top:14px">
            <div class="card-title">已提交</div>
            @foreach($done as $evaluation)
                <div class="row-list" style="margin-bottom:6px">
                    <div class="row">
                        <div class="r-main">
                            <strong>{{ $evaluation->offering?->course?->name }}</strong>
                            <div class="r-sub">{{ $evaluation->submitted_at?->format('m-d H:i') }} 提交</div>
                        </div>
                        <span class="chip ok">综合 {{ $evaluation->average() }} / 5</span>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@endsection
