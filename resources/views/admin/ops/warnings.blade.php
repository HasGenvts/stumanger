@extends('layouts.app')

@section('title', '学业预警')

@section('content')
    <section class="glass hero">
        <h1>学业预警</h1>
        <p class="sub">
            三条线：一学期挂科 ≥ {{ $lines['failed'] }} 学分（严重）、学期 GPA &lt; {{ $lines['gpa'] }}、离毕业要求差 ≥ {{ $lines['gap'] }} 学分。
            扫描结果会自动给学生发站内信。
        </p>
        <div class="toolbar" style="margin-top:10px;gap:8px;flex-wrap:wrap">
            <span class="chip warn">未解除 {{ $openCount }}</span>
            <a class="chip {{ request()->boolean('open') ? 'ok' : '' }}" href="{{ route('admin.warnings.index', ['open' => 1]) }}">只看未解除</a>
            @if($semester)
                <form method="POST" action="{{ route('admin.warnings.scan', $semester) }}">@csrf
                    <button class="btn btn-sm btn-primary">扫描 {{ $semester->name }}</button>
                </form>
            @endif
        </div>
    </section>

    @include('admin.ops._nav')

    <div class="glass card">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>学生</th><th>学期</th><th>类型</th><th>级别</th><th>说明</th><th>状态</th><th>操作</th></tr></thead>
                <tbody>
                @forelse($warnings as $warning)
                    <tr>
                        <td>{{ $warning->user?->name }}<div class="muted">{{ $warning->user?->student_no }} · {{ $warning->user?->major?->name }}</div></td>
                        <td class="muted">{{ $warning->semester?->name ?: '—' }}</td>
                        <td>{{ $types[$warning->type] ?? $warning->type }}</td>
                        <td><span class="chip {{ $warning->level === 'serious' ? 'danger' : 'warn' }}">{{ $warning->level === 'serious' ? '严重' : '一般' }}</span></td>
                        <td class="muted wrap">{{ $warning->message }}</td>
                        <td><span class="chip {{ $warning->resolved_at ? 'ok' : '' }}">{{ $warning->resolved_at ? '已解除' : '生效中' }}</span></td>
                        <td>
                            @unless($warning->resolved_at)
                                <form method="POST" action="{{ route('admin.warnings.resolve', $warning) }}">@csrf
                                    <button class="btn btn-sm">标记解除</button>
                                </form>
                            @endunless
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="muted">还没有预警记录，点上面的「扫描」跑一次</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="pager">{{ $warnings->links() }}</div>
    </div>
@endsection
