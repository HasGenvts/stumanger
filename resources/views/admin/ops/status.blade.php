@extends('layouts.app')

@section('title', '学籍异动')

@section('content')
    <section class="glass hero">
        <h1>学籍异动审批</h1>
        <p class="sub">休学 / 复学 / 退学 / 转专业 / 留级，通过后学生学籍状态立即同步，并推一条站内信</p>
        <div class="grid grid-4" style="margin-top:12px">
            @foreach(['active' => '在籍', 'suspended' => '休学', 'withdrawn' => '退学', 'graduated' => '毕业'] as $key => $label)
                <div class="stat"><div class="num">{{ $statusCounts[$key] ?? 0 }}</div><div class="muted">{{ $label }}</div></div>
            @endforeach
        </div>
        <div class="toolbar" style="margin-top:10px;gap:6px">
            @foreach(['pending' => '待审批', 'approved' => '已通过', 'rejected' => '已驳回', 'all' => '全部'] as $key => $label)
                <a class="chip {{ $status === $key ? 'ok' : '' }}" href="{{ route('admin.status.index', ['status' => $key]) }}">{{ $label }}</a>
            @endforeach
            <span class="chip warn">待审批 {{ $pendingCount }}</span>
        </div>
    </section>

    @include('admin.ops._nav')

    <div class="glass card">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>学生</th><th>异动类型</th><th>生效学期</th><th>理由</th><th>状态</th><th>操作</th></tr></thead>
                <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td>{{ $log->user?->name }}<div class="muted">{{ $log->user?->student_no }} · {{ $log->user?->major?->name }}</div></td>
                        <td>{{ $types[$log->type] ?? $log->type }}</td>
                        <td class="muted">{{ $log->semester?->name ?: '—' }}</td>
                        <td class="muted wrap">{{ $log->reason }}</td>
                        <td><span class="chip {{ $log->status === 'approved' ? 'ok' : ($log->status === 'rejected' ? 'danger' : 'warn') }}">{{ ['pending' => '待审批', 'approved' => '已通过', 'rejected' => '已驳回'][$log->status] }}</span></td>
                        <td class="toolbar" style="gap:6px">
                            @if($log->status === 'pending')
                                <form method="POST" action="{{ route('admin.status.approve', $log) }}">@csrf
                                    <button class="btn btn-sm btn-primary">通过</button>
                                </form>
                                <form method="POST" action="{{ route('admin.status.reject', $log) }}">@csrf
                                    <button class="btn btn-sm">驳回</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted">没有符合条件的记录</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="pager">{{ $logs->links() }}</div>
    </div>
@endsection
