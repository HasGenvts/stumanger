@extends('layouts.app')

@section('title', '选课')

@section('content')
    <section class="glass hero">
        <h1>选课中心</h1>
        <p class="sub">选课后可在「我的成绩」查看进度；已出的成绩不会因为退选而保留</p>
    </section>

    <div class="grid grid-3">
        @forelse($courses as $course)
            <div class="glass course-card">
                <div class="head">
                    <div>
                        <div class="name">{{ $course->name }}</div>
                        <div class="meta">{{ $course->teacher?->name ?: '待安排教师' }}</div>
                    </div>
                    <span class="badge">{{ $course->enrollments_count }} 人</span>
                </div>

                <div class="meta">{{ $course->description ?: '暂无课程简介' }}</div>

                <div class="actions">
                    @if(in_array($course->id, $enrolledIds, true))
                        <span class="badge student">已选</span>
                        <form novalidate method="POST" action="{{ route('student.courses.unenroll', $course) }}"
                              onsubmit="return armConfirm(this.querySelector('button'));">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-danger" type="submit"
                                    data-arm-label="确认退选？">退选</button>
                        </form>
                    @else
                        <form novalidate method="POST" action="{{ route('student.courses.enroll', $course) }}">
                            @csrf
                            <button class="btn btn-sm btn-primary" type="submit">选这门课</button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="glass card"><p class="muted">还没有开课</p></div>
        @endforelse
    </div>
@endsection
