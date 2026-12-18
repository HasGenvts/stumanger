@extends('layouts.app')

@section('title', '公告')

@section('content')
    <section class="glass hero">
        <h1>公告</h1>
        <p class="sub">教务发布的通知都在这里，未读会在导航上标数字</p>
    </section>

    @forelse($announcements as $announcement)
        @php($read = $announcement->reads->isNotEmpty())
        <div class="glass card" style="margin-bottom:14px;">
            <div class="card-title">
                <div>
                    <h2 style="display:flex;gap:8px;align-items:center;">
                        {{ $announcement->title }}
                        @if($announcement->is_pinned)<span class="chip warn">置顶</span>@endif
                        @unless($read)<span class="chip info">未读</span>@endunless
                    </h2>
                    <div class="muted" style="font-size:12.5px;">
                        {{ $announcement->published_at?->format('Y-m-d H:i') }} · {{ $announcement->author?->name ?? '教务' }}
                        · {{ \App\Models\Announcement::audiences()[$announcement->audience] ?? '全体' }}
                    </div>
                </div>
                @unless($read)
                    <form method="POST" action="{{ route('announcements.read', $announcement) }}" novalidate>
                        @csrf
                        <button class="btn btn-sm" type="submit">标记已读</button>
                    </form>
                @endunless
            </div>
            <p style="line-height:1.8;margin:0;white-space:pre-line;">{{ $announcement->body }}</p>
        </div>
    @empty
        <div class="glass card"><div class="empty">还没有公告</div></div>
    @endforelse

    {{ $announcements->links() }}
@endsection
