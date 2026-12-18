@extends('layouts.app')

@section('title', '调课申请')

@section('content')
    <section class="glass hero">
        <h1>调课 / 停课申请</h1>
        <p class="sub">提交后由教务审批；通过后系统自动改排课，学生课表同步更新</p>
    </section>

    <div class="split">
        <div class="glass card">
            <div class="card-title">提交申请</div>
            <form class="form" method="POST" action="{{ route('teacher.changes.store') }}">
                @csrf
                <div class="field"><label>课程</label>
                    <select class="input" name="offering_id">
                        @foreach($offerings as $offering)
                            <option value="{{ $offering->id }}">{{ $offering->course?->name }}（{{ $offering->schedule ?: '未排课' }}）</option>
                        @endforeach
                    </select>
                </div>
                <div class="field"><label>类型</label>
                    <select class="input" name="type">
                        <option value="change">调课（换时间/地点）</option>
                        <option value="cancel">停课</option>
                    </select>
                </div>
                <div class="field"><label>新排课（调课时必填）</label><input class="input" name="to_schedule" placeholder="如 周四 5-6 节 A203"></div>
                <div class="field"><label>理由</label><textarea class="input" name="reason" rows="3" required maxlength="300"></textarea></div>
                <div class="form-actions"><button class="btn btn-primary">提交申请</button></div>
            </form>
        </div>

        <div class="glass card">
            <div class="card-title">我的申请</div>
            @forelse($requests as $item)
                <div class="row-list" style="margin-bottom:8px">
                    <div class="row">
                        <div class="r-main">
                            <strong>{{ $item->offering?->course?->name }}</strong>
                            <div class="r-sub">{{ $item->typeLabel() }} · {{ $item->to_schedule ?: '停课' }}</div>
                        </div>
                        <span class="chip {{ $item->status === 'approved' ? 'ok' : ($item->status === 'rejected' ? 'danger' : 'warn') }}">{{ $statuses[$item->status] }}</span>
                    </div>
                </div>
            @empty
                <div class="empty">还没有提交过申请</div>
            @endforelse
        </div>
    </div>
@endsection
