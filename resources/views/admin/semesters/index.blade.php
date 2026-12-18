@extends('layouts.app')

@section('title', '学期与开课')

@section('content')
    <section class="glass hero">
        <h1>学期与开课</h1>
        <p class="sub">一门课每学期开一次；选课窗口、容量、上课时间都挂在开课上，归档后整体只读</p>
    </section>

    <div class="tabs">
        @foreach($semesters as $item)
            <a class="{{ $item->id === $selected->id ? 'active' : '' }}"
               href="{{ route('admin.semesters.index', ['semester_id' => $item->id]) }}">
                {{ $item->name }}
                @if($item->is_current)<span class="chip info">当前</span>@endif
                @if($item->isArchived())<span class="chip warn">已归档</span>@endif
            </a>
        @endforeach
    </div>

    <div style="margin-bottom:22px;">
        <div class="glass card">
            <div class="card-title">
                <h2>{{ $selected->name }} · 开课（{{ $offerings->count() }}）</h2>
                @unless($selected->isArchived())
                    <a class="btn-link" href="{{ route('admin.courses.create') }}">＋ 新建课程</a>
                @endunless
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                    <tr><th>课程</th><th>教师</th><th>排课</th><th>容量</th><th>状态</th><th style="text-align:right;">操作</th></tr>
                    </thead>
                    <tbody>
                    @forelse($offerings as $offering)
                        <tr>
                            <td>
                                {{ $offering->course?->name }}
                                <div class="muted" style="font-size:12px;">{{ $offering->course?->code }} · {{ $offering->course?->credit }} 学分</div>
                            </td>
                            <td class="muted">{{ $offering->teacher?->name ?: '待安排' }}</td>
                            <td class="muted">{{ $offering->schedule ?: '未排课' }}</td>
                            <td class="num">{{ $offering->active_enrollments_count }}{{ $offering->capacity ? ' / ' . $offering->capacity : '' }}</td>
                            <td>
                                <span class="chip {{ $offering->status === 'published' ? 'ok' : ($offering->status === 'archived' ? 'warn' : 'info') }}">
                                    {{ $offering->statusLabel() }}
                                </span>
                            </td>
                            <td style="text-align:right; white-space:nowrap;">
                                <a class="btn-link" href="{{ route('admin.offerings.edit', $offering) }}">设置</a>
                                <a class="btn-link" href="{{ route('exports.scores', $offering) }}" style="margin-left:8px;">导出</a>
                                <form class="inline-form" method="POST" action="{{ route('admin.offerings.toggle', $offering) }}" style="margin-left:8px;">
                                    @csrf
                                    <button class="btn-link" type="submit">{{ $offering->status === 'published' ? '关闭选课' : '开放选课' }}</button>
                                </form>
                                @if($offering->activeEnrollments()->where('score_status', 'submitted')->exists())
                                    <form class="inline-form" method="POST" action="{{ route('admin.grades.publish', $offering) }}" style="margin-left:8px;">
                                        @csrf
                                        <button class="btn-link" type="submit">发布成绩</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty">这个学期还没有开课</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="grid grid-3">
        <div>
            <div class="glass card" style="margin-bottom:18px;">
                <div class="card-title"><h2>新建学期</h2></div>
                <form method="POST" action="{{ route('admin.semesters.store') }}" novalidate class="form">
                    @csrf
                    <div class="field">
                        <label for="name">学期名称</label>
                        <input class="input" id="name" name="name" placeholder="2027-2028 秋季学期" required>
                    </div>
                    <div class="field">
                        <label for="starts_on">开学日期</label>
                        <input class="input" id="starts_on" name="starts_on" type="date">
                    </div>
                    <div class="field">
                        <label for="ends_on">结束日期</label>
                        <input class="input" id="ends_on" name="ends_on" type="date">
                    </div>
                    <label class="muted" style="font-size:13px;display:flex;gap:8px;align-items:center;">
                        <input type="checkbox" name="is_current" value="1"> 设为当前学期
                    </label>
                    <div class="form-actions">
                        <button class="btn btn-primary" type="submit">创建学期</button>
                    </div>
                </form>
            </div>

            <div class="glass card" style="margin-bottom:18px;">
                <div class="card-title"><h2>沿用上学期开课</h2></div>
                <form method="POST" action="{{ route('admin.semesters.copy', $selected) }}" novalidate class="form">
                    @csrf
                    <div class="field">
                        <label for="source_id">从哪个学期复制</label>
                        <select class="input" id="source_id" name="source_id" required>
                            @foreach($semesters as $item)
                                @continue($item->id === $selected->id)
                                <option value="{{ $item->id }}">{{ $item->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="new_name">或者新建一个学期再复制（可留空）</label>
                        <input class="input" id="new_name" name="new_name" placeholder="2027-2028 秋季学期">
                    </div>
                    <div class="form-actions">
                        <button class="btn" type="submit">复制开课</button>
                    </div>
                </form>
                <p class="muted" style="font-size:12.5px;margin-top:12px;">复制出来的是「未开放」状态，确认教师和排课后再手动开放选课。</p>
            </div>

            <div class="glass card">
                <div class="card-title"><h2>学期状态</h2></div>
                <div style="display:flex;flex-direction:column;gap:10px;">
                    <form method="POST" action="{{ route('admin.semesters.current', $selected) }}" novalidate>
                        @csrf @method('PUT')
                        <button class="btn btn-sm" type="submit" style="width:100%;">设为当前学期</button>
                    </form>
                    @if($selected->isArchived())
                        <form method="POST" action="{{ route('admin.semesters.reopen', $selected) }}" novalidate>
                            @csrf
                            <button class="btn btn-sm" type="submit" style="width:100%;">取消归档</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('admin.semesters.archive', $selected) }}" novalidate
                              onsubmit="return armConfirm(this.querySelector('button'));">
                            @csrf
                            <button class="btn btn-sm btn-danger" type="submit" data-arm-label="确认归档？成绩将只读" style="width:100%;">归档学期</button>
                        </form>
                    @endif
                    <p class="muted" style="font-size:12.5px;">归档后：选课、改分、退选全部关闭，只保留查询与导出。</p>
                </div>
            </div>
        </div>
    </div>
@endsection
