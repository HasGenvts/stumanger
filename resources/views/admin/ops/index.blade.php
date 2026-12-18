@extends('layouts.app')

@section('title', '教学运营')

@section('content')
    <section class="glass hero">
        <h1>教学运营中枢</h1>
        <p class="sub">{{ $semester?->name }} · 选课、学籍、培养方案、排课、成绩合规、评教、预警、工作量与开放接口，全部收在这一处</p>
        <div class="grid grid-4" style="margin-top:14px">
            <div class="stat"><div class="num">{{ $stats['majors'] }}</div><div class="muted">专业</div></div>
            <div class="stat"><div class="num">{{ $stats['programs'] }}</div><div class="muted">培养方案</div></div>
            <div class="stat"><div class="num">{{ $stats['pending'] }}</div><div class="muted">待审批事项</div></div>
            <div class="stat"><div class="num">{{ $stats['warnings'] }}</div><div class="muted">未解除预警</div></div>
        </div>
    </section>

    @include('admin.ops._nav')

    @foreach($modules as $group => $items)
        <h2 class="card-title" style="margin:18px 4px 8px">{{ $group }}</h2>
        <div class="grid grid-3">
            @foreach($items as $item)
                <a class="glass course-card" href="{{ route($item['route']) }}" style="text-decoration:none;color:inherit">
                    <div class="head">
                        <div class="name">{{ $item['title'] }}</div>
                        <span class="chip info">{{ $item['metric'] }}</span>
                    </div>
                    <div class="meta">{{ $item['desc'] }}</div>
                </a>
            @endforeach
        </div>
    @endforeach
@endsection
