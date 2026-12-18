@extends('layouts.app')

@section('title', '公告管理')

@section('content')
    <section class="glass hero">
        <h1>公告管理</h1>
        <p class="sub">发布后学生 / 教师首页会出现公告条，未读会在导航上显示数字</p>
    </section>

    <div class="split">
        <div class="glass card">
            <div class="card-title"><h2>已发布（{{ $announcements->total() }}）</h2></div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>标题</th><th>对象</th><th>已读</th><th>发布时间</th><th style="text-align:right;">操作</th></tr></thead>
                    <tbody>
                    @forelse($announcements as $item)
                        <tr>
                            <td>
                                {{ $item->title }}
                                @if($item->is_pinned)<span class="chip warn">置顶</span>@endif
                                <div class="muted" style="font-size:12.5px;">{{ \Illuminate\Support\Str::limit($item->body, 60) }}</div>
                            </td>
                            <td class="muted">{{ \App\Models\Announcement::audiences()[$item->audience] ?? $item->audience }}</td>
                            <td class="num">{{ $item->reads_count }}</td>
                            <td class="muted">{{ $item->published_at?->format('m-d H:i') }}</td>
                            <td style="text-align:right;">
                                <form class="inline-form" method="POST" action="{{ route('admin.announcements.destroy', $item) }}"
                                      onsubmit="return armConfirm(this.querySelector('button'));">
                                    @csrf @method('DELETE')
                                    <button class="btn-link" type="submit" data-arm-label="确认删除？">删除</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty">还没有公告</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $announcements->links() }}
        </div>

        <div class="glass card">
            <div class="card-title"><h2>发新公告</h2></div>
            <form method="POST" action="{{ route('admin.announcements.store') }}" novalidate class="form">
                @csrf
                <div class="field">
                    <label for="title">标题</label>
                    <input class="input" id="title" name="title" required>
                </div>
                <div class="field">
                    <label for="body">内容</label>
                    <textarea class="input" id="body" name="body" rows="6" required></textarea>
                </div>
                <div class="field">
                    <label for="audience">接收对象</label>
                    <select class="input" id="audience" name="audience">
                        @foreach(\App\Models\Announcement::audiences() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <label class="muted" style="font-size:13px;display:flex;gap:8px;align-items:center;">
                    <input type="checkbox" name="is_pinned" value="1"> 置顶显示
                </label>
                <div class="form-actions">
                    <button class="btn btn-primary" type="submit">发布</button>
                </div>
            </form>
        </div>
    </div>
@endsection
