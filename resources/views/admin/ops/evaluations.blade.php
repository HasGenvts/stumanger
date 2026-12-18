@extends('layouts.app')

@section('title', '评教')

@section('content')
    <section class="glass hero">
        <h1>学生评教</h1>
        <p class="sub">匿名打分，教务只看聚合结果；可设置「不评教不能查成绩」，逼出真实回收率</p>
        <form class="toolbar" method="GET" style="margin-top:10px">
            <select class="input" name="semester_id" onchange="this.form.submit()">
                @foreach($semesters as $item)
                    <option value="{{ $item->id }}" @selected($semester?->id === $item->id)>{{ $item->name }}</option>
                @endforeach
            </select>
        </form>
    </section>

    @include('admin.ops._nav')

    <div class="split">
        <div class="glass card">
            <div class="card-title">评教窗口</div>
            @forelse($windows as $item)
                <div class="panel">
                    <div class="panel-head">
                        <div>
                            <div class="panel-title">{{ $item->starts_at?->format('m-d H:i') }} ~ {{ $item->ends_at?->format('m-d H:i') }}</div>
                            <div class="panel-meta">
                                {{ $item->is_open ? '已开放' : '已关闭' }}
                                @if($item->require_before_scores) · 不评教不能查成绩 @endif
                            </div>
                        </div>
                        <div class="toolbar" style="gap:6px;margin:0">
                            <span class="chip {{ $item->isOpenNow() ? 'ok' : '' }}">{{ $item->isOpenNow() ? '进行中' : '不在窗口期' }}</span>
                            <form method="POST" action="{{ route('admin.evaluations.windows.toggle', $item) }}">@csrf
                                <button class="btn btn-sm">{{ $item->is_open ? '关闭' : '开放' }}</button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="empty">本学期还没开评教</div>
            @endforelse

            <div class="card-title" style="margin-top:16px">开启窗口</div>
            <form method="POST" action="{{ route('admin.evaluations.windows.store') }}">
                @csrf
                <input type="hidden" name="semester_id" value="{{ $semester?->id }}">
                <div class="field-grid">
                    <div class="field"><label>开始时间</label><input class="input" type="datetime-local" name="starts_at" required></div>
                    <div class="field"><label>结束时间</label><input class="input" type="datetime-local" name="ends_at" required></div>
                    <button class="btn btn-sm btn-primary">开启</button>
                </div>
                <label class="muted" style="font-size:13px;margin-top:10px;display:block">
                    <input type="checkbox" name="require_before_scores" value="1"> 不评教不能查成绩
                </label>
            </form>
        </div>

        <div class="glass card">
            <div class="card-title">评教结果（按课程聚合）</div>
            @forelse($summary as $row)
                <div class="panel">
                    <div class="panel-head">
                        <div>
                            <div class="panel-title">{{ $row['offering']?->course?->name }}</div>
                            <div class="panel-meta">{{ $row['offering']?->teacher?->name }} · {{ $row['count'] }} 份</div>
                        </div>
                        <span class="chip {{ $row['average'] >= 4.5 ? 'ok' : ($row['average'] < 3.5 ? 'warn' : 'info') }}">综合 {{ $row['average'] }} / 5</span>
                    </div>
                    <div class="qa-grid" style="margin-top:8px">
                        @foreach($row['per_question'] as $key => $value)
                            <div>{{ \App\Models\Evaluation::QUESTIONS[$key] ?? $key }} <b>{{ $value }}</b></div>
                        @endforeach
                    </div>
                    @foreach($row['comments'] as $comment)
                        <div class="panel-meta" style="margin-top:6px">“{{ $comment }}”</div>
                    @endforeach
                </div>
            @empty
                <div class="empty">本学期还没有评教数据</div>
            @endforelse
        </div>
    </div>
@endsection
