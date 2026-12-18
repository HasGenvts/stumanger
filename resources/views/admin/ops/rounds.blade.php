@extends('layouts.app')

@section('title', '选课轮次与候补')

@section('content')
    <section class="glass hero">
        <h1>选课轮次 · 抽签 · 候补</h1>
        <p class="sub">预选（志愿抽签）→ 正选（先到先得）→ 补退选；满员自动进候补，退选后按队列递补</p>
        <form class="toolbar" method="GET" style="margin-top:10px">
            <select class="input" name="semester_id" onchange="this.form.submit()">
                @foreach($semesters as $item)
                    <option value="{{ $item->id }}" @selected($semester?->id === $item->id)>{{ $item->name }}</option>
                @endforeach
            </select>
        </form>
    </section>

    @include('admin.ops._nav')

    <div class="glass card" style="margin-bottom:18px">
        <div class="card-title">本学期轮次</div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>轮次</th><th>阶段</th><th>时间窗</th><th>学分上限</th><th>状态</th><th>操作</th></tr></thead>
                <tbody>
                @forelse($rounds as $round)
                    <tr>
                        <td>{{ $round->name }}</td>
                        <td><span class="chip info">{{ $round->phaseLabel() }}</span></td>
                        <td class="muted" style="white-space:nowrap">{{ $round->starts_at?->format('m-d H:i') }} ~ {{ $round->ends_at?->format('m-d H:i') }}</td>
                        <td class="num">{{ rtrim(rtrim(number_format($round->credit_cap, 1), '0'), '.') }}</td>
                        <td>
                            @if($round->isOpen())
                                <span class="chip ok">进行中</span>
                            @else
                                <span class="chip">{{ $round->is_active ? '未开始/已结束' : '已关闭' }}</span>
                            @endif
                        </td>
                        <td>
                            <div class="toolbar" style="gap:6px;margin:0">
                                <form method="POST" action="{{ route('admin.rounds.toggle', $round) }}">@csrf
                                    <button class="btn btn-sm">{{ $round->is_active ? '关闭' : '开启' }}</button>
                                </form>
                                @if($round->allows_lottery)
                                    <form method="POST" action="{{ route('admin.rounds.lottery', $round) }}" onsubmit="return armConfirm(this.querySelector('button'));">@csrf
                                        <button class="btn btn-sm btn-primary" data-arm-label="确认抽签？">抽签</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted">本学期还没有配置轮次</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="grid grid-2">
        <div class="glass card">
            <div class="card-title">候补队列（{{ $waiting->count() }} 人）</div>
            @forelse($waiting as $index => $row)
                <div class="row-list" style="margin-bottom:8px">
                    <div class="row">
                        <div class="r-main">
                            <strong>{{ $index + 1 }}. {{ $row->student?->name }}</strong>
                            <div class="r-sub">{{ $row->student?->student_no }} · {{ $row->offering?->course?->name }}</div>
                        </div>
                        <div class="toolbar" style="gap:6px;margin:0">
                            <form method="POST" action="{{ route('admin.waitlists.promote', $row) }}">@csrf
                                <button class="btn btn-sm btn-primary">递补</button>
                            </form>
                            <form method="POST" action="{{ route('admin.waitlists.cancel', $row) }}">@csrf
                                <button class="btn btn-sm">取消</button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="empty">暂无候补</div>
            @endforelse
        </div>

        <div class="glass card">
            <div class="card-title">新建轮次</div>
            <form class="form" method="POST" action="{{ route('admin.rounds.store') }}">
                @csrf
                <input type="hidden" name="semester_id" value="{{ $semester?->id }}">
                <div class="field"><label>轮次名称</label>
                    <input class="input" name="name" placeholder="如 2026 春正选" required>
                </div>
                <div class="field-grid">
                    <div class="field"><label>阶段</label>
                        <select class="input" name="phase">
                            @foreach($phases as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                        </select>
                    </div>
                    <div class="field"><label>学分上限</label>
                        <input class="input" name="credit_cap" value="25">
                    </div>
                </div>
                <div class="field-grid">
                    <div class="field"><label>开始时间</label><input class="input" type="datetime-local" name="starts_at" required></div>
                    <div class="field"><label>结束时间</label><input class="input" type="datetime-local" name="ends_at" required></div>
                </div>
                <label class="muted" style="font-size:13px"><input type="checkbox" name="allows_lottery" value="1"> 允许抽签（预选阶段用）</label>
                <div class="form-actions"><button class="btn btn-primary">创建轮次</button></div>
            </form>
        </div>
    </div>
@endsection
