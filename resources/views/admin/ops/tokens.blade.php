@extends('layouts.app')

@section('title', 'API Token')

@section('content')
    <section class="glass hero">
        <h1>API Token</h1>
        <p class="sub">给小程序、自助打印终端、第三方系统签发只读 Token；库里只存 SHA-256，明文只显示一次</p>
    </section>

    @include('admin.ops._nav')

    @if($plain)
        <div class="glass card" style="margin-bottom:12px;border-color:#2f9e66">
            <div class="card-title">新 Token（只显示这一次，请立刻复制）</div>
            <code class="input" style="display:block;padding:10px;user-select:all">{{ $plain }}</code>
            <div class="muted" style="margin-top:8px">调用示例：<code>curl -H "X-Api-Token: {{ $plain }}" {{ url('/api/v1/scores') }}</code></div>
        </div>
    @endif

    <div class="split">
        <div class="glass card">
            <div class="card-title">已签发（{{ $tokens->count() }}）</div>
            @forelse($tokens as $token)
                <div class="row-list" style="margin-bottom:8px">
                    <div class="row">
                        <div class="r-main">
                            <strong>{{ $token->name }}</strong>
                            <div class="r-sub">{{ $token->user?->name }} · {{ implode(' / ', $token->abilities_json ?? []) }}</div>
                            <div class="r-sub">最近使用 {{ $token->last_used_at?->format('m-d H:i') ?: '未使用' }} · 过期 {{ $token->expires_at?->format('Y-m-d') ?: '长期' }}</div>
                        </div>
                        <form method="POST" action="{{ route('admin.tokens.destroy', $token) }}" onsubmit="return armConfirm(this.querySelector('button'));">@csrf @method('DELETE')
                            <button class="btn btn-sm btn-danger" data-arm-label="确认撤销？">撤销</button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="empty">还没有 Token</div>
            @endforelse
        </div>

        <div class="glass card">
            <div class="card-title">签发新 Token</div>
            <form class="form" method="POST" action="{{ route('admin.tokens.store') }}">
                @csrf
                <div class="field"><label>名称</label><input class="input" name="name" placeholder="如 自助打印终端" required></div>
                <div class="field"><label>能力</label>
                    @foreach($abilities as $key => $label)
                        <label class="muted" style="display:block"><input type="checkbox" name="abilities[]" value="{{ $key }}" @checked($key === 'read')> {{ $label }}</label>
                    @endforeach
                </div>
                <div class="field"><label>有效期（天，留空为长期）</label><input class="input" name="expires_in_days" placeholder="365"></div>
                <div class="form-actions"><button class="btn btn-primary">签发</button></div>
            </form>
            <div class="panel-meta" style="margin-top:12px">可用端点（请求头 <code>X-Api-Token</code>）</div>
            <div class="qa-grid" style="margin-top:6px">
                <div><code>GET /api/v1/me</code></div>
                <div><code>GET /api/v1/semester</code></div>
                <div><code>GET /api/v1/courses</code></div>
                <div><code>GET /api/v1/scores</code></div>
                <div><code>GET /api/v1/timetable</code></div>
                <div><code>GET /api/v1/graduation</code></div>
                <div><code>GET /api/v1/students/{学号}/scores</code></div>
            </div>
        </div>
    </div>
@endsection
