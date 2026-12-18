@extends('layouts.app')

@section('title', '消息中心')

@section('content')
    <section class="glass hero">
        <h1>消息中心</h1>
        <p class="sub">站内信必发；邮件、短信按每个用户的订阅设置落一条记录（接真实网关只改 Notifier 一处）</p>
        <div class="grid grid-3" style="margin-top:12px">
            <div class="stat"><div class="num">{{ $stats['total'] }}</div><div class="muted">累计消息</div></div>
            <div class="stat"><div class="num">{{ $stats['unread'] }}</div><div class="muted">未读</div></div>
            <div class="stat"><div class="num">{{ $stats['subs'] }}</div><div class="muted">订阅配置</div></div>
        </div>
    </section>

    @include('admin.ops._nav')

    <div class="split">
        <div class="glass card">
            <div class="card-title">群发消息</div>
            <form class="form" method="POST" action="{{ route('admin.messages.send') }}">
                @csrf
                <div class="field"><label>对象</label>
                    <div class="toolbar" style="flex-wrap:wrap">
                        <select class="input" name="audience">
                            <option value="all">全体用户</option>
                            <option value="role">按角色</option>
                            <option value="user">指定用户 ID</option>
                        </select>
                        <select class="input" name="role">
                            @foreach($roleCounts as $role)<option value="{{ $role->slug }}">{{ $role->name }}（{{ $role->users_count }}）</option>@endforeach
                        </select>
                        <input class="input" name="user_ids" placeholder="用户 ID，逗号分隔">
                    </div>
                </div>
                <div class="field"><label>标题</label><input class="input" name="title" required maxlength="120"></div>
                <div class="field"><label>正文</label><textarea class="input" name="body" rows="3" maxlength="1000"></textarea></div>
                <div class="form-actions"><button class="btn btn-primary">发送</button></div>
            </form>
            <div class="muted" style="margin-top:8px">事件类型：@foreach($events as $key => $label){{ $label }}@if(! $loop->last) · @endif @endforeach</div>
        </div>

        <div class="glass card">
            <div class="card-title">发送记录</div>
            @forelse($messages as $message)
                <div class="row-list" style="margin-bottom:8px">
                    <div class="row">
                        <div class="r-main">
                            <strong>{{ $message->title }}</strong>
                            <div class="r-sub">{{ $message->user?->name ?: '—' }} · {{ $message->created_at?->format('m-d H:i') }}</div>
                        </div>
                        <div class="toolbar" style="gap:6px;margin:0">
                            <span class="chip">{{ $message->channel }}</span>
                            <span class="chip {{ $message->read_at ? 'ok' : '' }}">{{ $message->read_at ? '已读' : '未读' }}</span>
                        </div>
                    </div>
                </div>
            @empty
                <div class="empty">还没有消息</div>
            @endforelse
            <div class="pager">{{ $messages->links() }}</div>
        </div>
    </div>
@endsection
