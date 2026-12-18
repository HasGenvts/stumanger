@extends('layouts.app')

@section('title', '成绩复核与缓考免修')

@section('content')
    <section class="glass hero">
        <h1>成绩复核 · 缓考 · 免修</h1>
        <p class="sub">复核走「学生申请 → 教务裁定」两步；缓考通过后成绩单标注 deferred，免修通过直接按合格记入</p>
        <div class="toolbar" style="margin-top:10px;gap:6px">
            <a class="chip {{ $tab === 'appeals' ? 'ok' : '' }}" href="{{ route('admin.appeals.index', ['tab' => 'appeals']) }}">成绩复核（{{ $pendingAppeals }}）</a>
            <a class="chip {{ $tab === 'requests' ? 'ok' : '' }}" href="{{ route('admin.appeals.index', ['tab' => 'requests']) }}">缓考免修（{{ $pendingRequests }}）</a>
        </div>
    </section>

    @include('admin.ops._nav')

    @if($tab === 'requests')
        <div class="glass card">
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>学生</th><th>课程</th><th>类型</th><th>理由</th><th>状态</th><th>操作</th></tr></thead>
                    <tbody>
                    @forelse($requests as $item)
                        <tr>
                            <td>{{ $item->enrollment?->student?->name }}</td>
                            <td>{{ $item->enrollment?->course?->name }}</td>
                            <td><span class="chip info">{{ $types[$item->type] ?? $item->type }}</span></td>
                            <td class="muted wrap">{{ $item->reason }}</td>
                            <td><span class="chip {{ $item->status === 'approved' ? 'ok' : ($item->status === 'rejected' ? 'danger' : 'warn') }}">{{ $item->status }}</span></td>
                            <td class="toolbar" style="gap:6px">
                                @if($item->status === 'pending')
                                    <form method="POST" action="{{ route('admin.score-requests.resolve', $item) }}">@csrf
                                        <input type="hidden" name="decision" value="approved">
                                        <button class="btn btn-sm btn-primary">批准</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.score-requests.resolve', $item) }}">@csrf
                                        <input type="hidden" name="decision" value="rejected">
                                        <button class="btn btn-sm">驳回</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="muted">还没有缓考/免修申请</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="pager">{{ $requests->links() }}</div>
        </div>
    @else
        <div class="glass card">
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>学生</th><th>课程</th><th>当前成绩</th><th>复核理由</th><th>状态</th><th>裁定</th></tr></thead>
                    <tbody>
                    @forelse($appeals as $item)
                        <tr>
                            <td>{{ $item->student?->name }}</td>
                            <td>{{ $item->enrollment?->course?->name }}</td>
                            <td>{{ $item->enrollment?->total_score ?? '—' }}</td>
                            <td class="muted wrap">{{ $item->reason }}</td>
                            <td><span class="chip {{ $item->status === 'approved' ? 'ok' : ($item->status === 'rejected' ? 'danger' : 'warn') }}">{{ $statuses[$item->status] ?? $item->status }}</span></td>
                            <td>
                                @if($item->status === 'pending')
                                    <form method="POST" action="{{ route('admin.appeals.resolve', $item) }}" class="toolbar" style="gap:4px">@csrf
                                        <input class="input" style="max-width:120px" name="admin_note" placeholder="裁定说明">
                                        <button class="btn btn-sm btn-primary" name="decision" value="approved">更正</button>
                                        <button class="btn btn-sm" name="decision" value="rejected">维持</button>
                                    </form>
                                @else
                                    <span class="muted">{{ $item->admin_note ?: '—' }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="muted">还没有复核申请</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="pager">{{ $appeals->links() }}</div>
        </div>
    @endif
@endsection
