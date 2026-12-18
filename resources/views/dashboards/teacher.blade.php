@extends('layouts.app')

@section('title', '教师工作台')

@section('content')
    <section class="glass hero">
        <h1>我的课程</h1>
        <p class="sub">{{ $semester->name }} · 点击课程进入成绩录入，学生的总评会按本次开课的权重自动计算</p>
    </section>

    @if($offerings->isEmpty())
        <div class="glass card">
            <p class="muted">本学期还没有分配给你的课程，请联系教务管理员。</p>
        </div>
    @else
        <div class="grid grid-3">
            @foreach($offerings as $offering)
                @php($course = $offering->course)
                <div class="glass course-card">
                    <div class="head">
                        <div>
                            <div class="name">{{ $course?->name }}</div>
                            <div class="meta">{{ $course?->description ?: '暂无课程简介' }}</div>
                        </div>
                        <span class="badge">{{ $offering->active_enrollments_count }} 人</span>
                    </div>

                    <div class="meta">
                        {{ $course?->credit ? rtrim(rtrim(number_format($course->credit, 1), '0'), '.') . ' 学分' : '' }}
                        {{ $offering->schedule ? ' · ' . $offering->schedule : '' }}
                    </div>

                    <div class="meta">
                        权重：平时 {{ rtrim(rtrim(number_format($offering->weightConfig()->usual, 2), '0'), '.') }}
                        · 期中 {{ rtrim(rtrim(number_format($offering->weightConfig()->midterm, 2), '0'), '.') }}
                        · 实验 {{ rtrim(rtrim(number_format($offering->weightConfig()->lab, 2), '0'), '.') }}
                        · 期末 {{ rtrim(rtrim(number_format($offering->weightConfig()->final, 2), '0'), '.') }}
                    </div>

                    <div class="actions">
                        <a class="btn btn-primary btn-sm" href="{{ route('teacher.scores.index', $course) }}">录入成绩</a>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@endsection
