@extends('layouts.app')

@section('title', '绩点规则')

@section('content')
    <section class="glass hero">
        <h1>绩点规则版本</h1>
        <p class="sub">按年级挂不同换算表：新生用新规则，老生按入学当年的规则算，历史成绩不会被追溯篡改</p>
    </section>

    @include('admin.ops._nav')

    <div class="split">
        <div class="glass card">
            <div class="card-title">已有规则</div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>适用年级</th><th>分制</th><th>换算表</th><th>状态</th><th>操作</th></tr></thead>
                    <tbody>
                    @forelse($rules as $rule)
                        <tr>
                            <td>{{ $rule->grade_year ?: '默认（全部）' }}</td>
                            <td>{{ $rule->scale }}</td>
                            <td>
                                <div class="qa-grid" style="grid-template-columns:repeat(auto-fit,minmax(74px,1fr));min-width:240px">
                                    @foreach($rule->table_json as $min => $point)
                                        <div>{{ $min }}+ <b>{{ $point }}</b></div>
                                    @endforeach
                                </div>
                            </td>
                            <td><span class="chip {{ $rule->is_active ? 'ok' : '' }}">{{ $rule->is_active ? '生效' : '历史' }}</span></td>
                            <td>
                                <form method="POST" action="{{ route('admin.gpa.toggle', $rule) }}">@csrf
                                    <button class="btn btn-sm">{{ $rule->is_active ? '停用' : '启用' }}</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="muted">还没有自定义规则，系统按 4.0 制默认表计算</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="glass card">
            <div class="card-title">新建版本（默认表预填，可改）</div>
            <form class="form" method="POST" action="{{ route('admin.gpa.store') }}">
                @csrf
                <div class="field-grid">
                    <div class="field"><label>适用年级</label><input class="input" name="grade_year" placeholder="如 2026"></div>
                    <div class="field"><label>分制</label>
                        <select class="input" name="scale"><option value="4.0">4.0 制</option><option value="5.0">5.0 制</option></select>
                    </div>
                </div>
                <div class="muted" style="font-size:13px">分数下限 → 绩点（默认表已预填，可直接改）</div>
                <div class="gpa-rows">
                    @foreach($defaultTable as $min => $point)
                        <div class="gpa-row">
                            <input class="input" name="rows[{{ $loop->index }}][min]" value="{{ $min }}" aria-label="分数下限">
                            <span class="muted">分 →</span>
                            <input class="input" name="rows[{{ $loop->index }}][point]" value="{{ $point }}" aria-label="绩点">
                        </div>
                    @endforeach
                </div>
                <div class="form-actions"><button class="btn btn-primary">保存并生效</button></div>
            </form>
        </div>
    </div>
@endsection
