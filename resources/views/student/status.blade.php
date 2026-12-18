@extends('layouts.app')

@section('title', '学籍异动')

@section('content')
    <section class="glass hero">
        <h1>学籍异动申请</h1>
        <p class="sub">休学 / 复学 / 退学 / 转专业 / 留级，提交后由学院与教务审批，通过后学籍状态自动更新</p>
    </section>

    <div class="split">
        <div class="glass card">
            <div class="card-title">提交申请</div>
            <form class="form" method="POST" action="{{ route('student.status.store') }}">
                @csrf
                <div class="field"><label>异动类型</label>
                    <select class="input" name="type">
                        @foreach($types as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                    </select>
                </div>
                <div class="field"><label>理由</label><textarea class="input" name="reason" rows="3" required maxlength="300" placeholder="请写明原因与联系方式"></textarea></div>
                <div class="muted">生效学期：{{ $semester?->name ?: '—' }}</div>
                <div class="form-actions"><button class="btn btn-primary">提交申请</button></div>
            </form>
        </div>

        <div class="glass card">
            <div class="card-title">我的申请记录</div>
            @forelse($logs as $log)
                <div class="row-list" style="margin-bottom:8px">
                    <div class="row">
                        <div class="r-main">
                            <strong>{{ $log->typeLabel() }}</strong>
                            <div class="r-sub">{{ $log->semester?->name ?: '—' }} · {{ $log->reason }}</div>
                        </div>
                        <span class="chip {{ $log->status === 'approved' ? 'ok' : ($log->status === 'rejected' ? 'danger' : 'warn') }}">{{ ['pending' => '待审批', 'approved' => '已通过', 'rejected' => '已驳回'][$log->status] }}</span>
                    </div>
                </div>
            @empty
                <div class="empty">还没有提交过申请</div>
            @endforelse
        </div>
    </div>
@endsection
