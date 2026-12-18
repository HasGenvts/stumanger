@extends('layouts.app')

@section('title', '审计日志')

@section('content')
    <section class="glass hero">
        <h1>审计日志</h1>
        <p class="sub">登录、改分、退选、发布、建号等写操作都会留痕，可筛选可追溯</p>
    </section>

    <div class="glass card">
        <form novalidate method="GET" action="{{ route('admin.audit.index') }}" class="toolbar">
            <div class="field">
                <label for="action">动作</label>
                <select class="input" id="action" name="action">
                    <option value="">全部</option>
                    @foreach($actions as $action)
                        <option value="{{ $action }}" @selected($filters['action'] === $action)>{{ $action }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="user">操作人</label>
                <input class="input" id="user" name="user" value="{{ $filters['user'] }}" placeholder="姓名或账号">
            </div>
            <div class="field">
                <label for="from">从</label>
                <input class="input" id="from" name="from" type="date" value="{{ $filters['from'] }}">
            </div>
            <div class="field">
                <label for="to">到</label>
                <input class="input" id="to" name="to" type="date" value="{{ $filters['to'] }}">
            </div>
            <button class="btn" type="submit">筛选</button>
            <a class="btn" href="{{ route('admin.audit.index') }}">重置</a>
        </form>

        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>时间</th><th>动作</th><th>操作人</th><th>说明</th><th>IP</th></tr></thead>
                <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td class="num muted">{{ $log->created_at?->format('m-d H:i:s') }}</td>
                        <td><span class="chip {{ str_contains($log->action, 'failed') || str_contains($log->action, 'locked') ? 'warn' : '' }}">{{ $log->actionLabel() }}</span></td>
                        <td>{{ $log->user?->name ?? '系统' }}</td>
                        <td class="muted">{{ $log->description }}</td>
                        <td class="num muted">{{ $log->ip }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty">没有匹配的日志</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $logs->links() }}
    </div>
@endsection
