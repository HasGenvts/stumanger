@extends('layouts.app')

@section('title', '调课审批')

@section('content')
    <section class="glass hero">
        <h1>调课 / 停课审批</h1>
        <p class="sub">教师提交申请，教务通过后系统自动改排课（或把课程置为停开），教师收到站内信</p>
        <div class="toolbar" style="margin-top:10px;gap:6px">
            @foreach($statuses as $key => $label)
                <a class="chip {{ $status === $key ? 'ok' : '' }}" href="{{ route('admin.changes.index', ['status' => $key]) }}">{{ $label }}</a>
            @endforeach
            <span class="chip warn">待审批 {{ $pendingCount }}</span>
        </div>
    </section>

    @include('admin.ops._nav')

    <div class="glass card">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>课程</th><th>类型</th><th>原排课</th><th>新排课</th><th>理由</th><th>申请人</th><th>状态</th><th>操作</th></tr></thead>
                <tbody>
                @forelse($requests as $item)
                    <tr>
                        <td>{{ $item->offering?->course?->name }}</td>
                        <td>{{ $item->typeLabel() }}</td>
                        <td class="muted">{{ $item->from_schedule ?: '—' }}</td>
                        <td class="muted">{{ $item->to_schedule ?: '停开' }}</td>
                        <td class="muted wrap">{{ $item->reason }}</td>
                        <td>{{ $item->requester?->name ?: '—' }}</td>
                        <td><span class="chip {{ $item->status === 'approved' ? 'ok' : ($item->status === 'rejected' ? 'danger' : 'warn') }}">{{ $statuses[$item->status] }}</span></td>
                        <td class="toolbar" style="gap:6px">
                            @if($item->status === 'pending')
                                <form method="POST" action="{{ route('admin.changes.approve', $item) }}">@csrf
                                    <button class="btn btn-sm btn-primary">通过</button>
                                </form>
                                <form method="POST" action="{{ route('admin.changes.reject', $item) }}">@csrf
                                    <button class="btn btn-sm">驳回</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="muted">没有符合条件的申请</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="pager">{{ $requests->links() }}</div>
    </div>
@endsection
