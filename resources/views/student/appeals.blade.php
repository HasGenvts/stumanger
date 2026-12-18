@extends('layouts.app')

@section('title', '成绩复核与缓考免修')

@section('content')
    <section class="glass hero">
        <h1>成绩复核 · 缓考 · 免修</h1>
        <p class="sub">对已发布成绩有疑问可申请复核；因病或其他原因可申请缓考，已修课程可申请免修</p>
    </section>

    <div class="split">
        <div class="glass card">
            <div class="card-title">申请成绩复核</div>
            <form class="form" method="POST" action="{{ route('student.appeals.store') }}">
                @csrf
                <div class="field"><label>课程</label>
                    <select class="input" name="enrollment_id">
                        @foreach($enrollments->where('score_status', 'published') as $enrollment)
                            <option value="{{ $enrollment->id }}">{{ $enrollment->course?->name }} · {{ $enrollment->total_score }} 分</option>
                        @endforeach
                    </select>
                </div>
                <div class="field"><label>复核理由</label><textarea class="input" name="reason" rows="3" required maxlength="400"></textarea></div>
                <div class="form-actions"><button class="btn btn-primary">提交复核</button></div>
            </form>

            <div class="card-title" style="margin-top:16px">申请缓考 / 免修</div>
            <form class="form" method="POST" action="{{ route('student.score-requests.store') }}">
                @csrf
                <div class="field"><label>课程</label>
                    <select class="input" name="enrollment_id">
                        @foreach($enrollments as $enrollment)
                            <option value="{{ $enrollment->id }}">{{ $enrollment->course?->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="toolbar">
                    <select class="input" name="type">
                        @foreach($types as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                    </select>
                </div>
                <div class="field"><label>理由</label><textarea class="input" name="reason" rows="2" required maxlength="400"></textarea></div>
                <div class="form-actions"><button class="btn">提交申请</button></div>
            </form>
        </div>

        <div class="glass card">
            <div class="card-title">我的复核记录</div>
            @forelse($appeals as $appeal)
                <div class="row-list" style="margin-bottom:8px">
                    <div class="row">
                        <div class="r-main">
                            <strong>{{ $appeal->enrollment?->course?->name }}</strong>
                            <div class="r-sub">{{ $appeal->reason }}</div>
                        </div>
                        <span class="chip {{ $appeal->status === 'approved' ? 'ok' : ($appeal->status === 'rejected' ? 'danger' : 'warn') }}">{{ $statuses[$appeal->status] ?? $appeal->status }}</span>
                    </div>
                </div>
            @empty
                <div class="empty">还没有复核记录</div>
            @endforelse

            <div class="card-title" style="margin-top:16px">我的缓考/免修记录</div>
            @forelse($requests as $item)
                <div class="row-list" style="margin-bottom:8px">
                    <div class="row">
                        <div class="r-main">
                            <strong>{{ $item->enrollment?->course?->name }}</strong>
                            <div class="r-sub">{{ $types[$item->type] ?? $item->type }}</div>
                        </div>
                        <span class="chip {{ $item->status === 'approved' ? 'ok' : ($item->status === 'rejected' ? 'danger' : 'warn') }}">{{ $item->status }}</span>
                    </div>
                </div>
            @empty
                <div class="empty">还没有缓考/免修记录</div>
            @endforelse
        </div>
    </div>
@endsection
