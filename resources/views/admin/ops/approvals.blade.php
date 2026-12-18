@extends('layouts.app')

@section('title', '开课审批')

@section('content')
    <section class="glass hero">
        <h1>开课审批流</h1>
        <p class="sub">教师提交 → 教务审批 → 通过后才进入选课池；驳回需写理由，教师会收到站内信</p>
        <div class="toolbar" style="margin-top:10px;gap:6px;flex-wrap:wrap">
            @foreach($labels as $key => $label)
                <a class="chip {{ $status === $key ? 'ok' : '' }}" href="{{ route('admin.approvals.index', ['status' => $key]) }}">{{ $label }}</a>
            @endforeach
            <span class="chip warn">待审批 {{ $pendingCount }}</span>
        </div>
    </section>

    @include('admin.ops._nav')

    <div class="glass card">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>课程</th><th>教师</th><th>学期</th><th>排课</th><th>状态</th><th>操作</th></tr></thead>
                <tbody>
                @forelse($offerings as $offering)
                    <tr>
                        <td>{{ $offering->course?->name }}</td>
                        <td>{{ $offering->teacher?->name ?: '待安排' }}</td>
                        <td class="muted">{{ $offering->semester?->name }}</td>
                        <td class="muted">{{ $offering->schedule ?: '—' }}</td>
                        <td>
                            <span class="chip {{ $offering->approval_status === 'approved' ? 'ok' : ($offering->approval_status === 'rejected' ? 'danger' : 'warn') }}">
                                {{ $labels[$offering->approval_status] ?? $offering->approval_status }}
                            </span>
                            @if($offering->reject_reason)<div class="muted">{{ $offering->reject_reason }}</div>@endif
                        </td>
                        <td class="toolbar" style="gap:6px">
                            @if($offering->approval_status !== 'approved')
                                <form method="POST" action="{{ route('admin.approvals.approve', $offering) }}">@csrf
                                    <button class="btn btn-sm btn-primary">通过</button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('admin.approvals.reject', $offering) }}" class="toolbar" style="gap:4px">@csrf
                                <input class="input" style="max-width:130px" name="reject_reason" placeholder="驳回理由">
                                <button class="btn btn-sm btn-danger">驳回</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted">这个状态下没有开课记录</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="pager">{{ $offerings->links() }}</div>
    </div>
@endsection
