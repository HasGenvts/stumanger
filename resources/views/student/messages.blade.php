@extends('layouts.app')

@section('title', '消息中心')

@section('content')
    <section class="glass hero">
        <h1>消息中心</h1>
        <p class="sub">选课结果、候补递补、成绩发布、学籍异动、学业预警都会推到这里；可单独设置哪些事件要收短信或邮件</p>
        <div class="toolbar" style="margin-top:10px;gap:8px">
            <span class="chip warn">未读 {{ $unread }}</span>
            <form method="POST" action="{{ route('student.messages.read-all') }}">@csrf
                <button class="btn btn-sm">全部标记已读</button>
            </form>
        </div>
    </section>

    <div class="split">
        <div class="glass card">
            <div class="card-title">收件箱</div>
            @forelse($messages as $message)
                <div class="banner {{ $message->read_at ? '' : 'pinned' }}" style="margin-bottom:8px">
                    <div class="toolbar" style="justify-content:space-between">
                        <strong>{{ $message->title }}</strong>
                        <span class="chip {{ $message->read_at ? '' : 'warn' }}">{{ $message->eventLabel() }}</span>
                    </div>
                    <div class="muted">{{ $message->body }}</div>
                    <div class="toolbar" style="margin-top:6px;gap:8px">
                        <span class="muted">{{ $message->created_at?->format('m-d H:i') }} · {{ $message->channel }}</span>
                        @unless($message->read_at)
                            <form method="POST" action="{{ route('student.messages.read', $message) }}">@csrf
                                <button class="btn btn-sm">标记已读</button>
                            </form>
                        @endunless
                    </div>
                </div>
            @empty
                <div class="empty">还没有收到消息</div>
            @endforelse
            <div class="pager">{{ $messages->links() }}</div>
        </div>

        <div class="glass card">
            <div class="card-title">订阅设置</div>
            <p class="muted">站内信始终接收；勾选后额外记录邮件 / 短信发送。</p>
            @foreach($events as $key => $label)
                <form class="form" method="POST" action="{{ route('student.messages.subscribe') }}" style="margin-bottom:8px">
                    @csrf
                    <input type="hidden" name="event" value="{{ $key }}">
                    <div class="toolbar" style="justify-content:space-between">
                        <span>{{ $label }}</span>
                        <div class="toolbar" style="gap:6px">
                            <label class="muted"><input type="checkbox" name="channels[]" value="mail" @checked(in_array('mail', $subs[$key]->channels_json ?? [], true))> 邮件</label>
                            <label class="muted"><input type="checkbox" name="channels[]" value="sms" @checked(in_array('sms', $subs[$key]->channels_json ?? [], true))> 短信</label>
                            <button class="btn btn-sm">保存</button>
                        </div>
                    </div>
                </form>
            @endforeach
        </div>
    </div>
@endsection
