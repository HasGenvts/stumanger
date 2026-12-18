@extends('layouts.app')

@section('title', '课程管理')

@section('content')
    <section class="glass hero">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;">
            <div>
                <h1>课程管理</h1>
                <p class="sub" style="margin:0;">{{ $semester->name }} · 维护课程主数据、本学期开课教师与成绩权重</p>
            </div>
            <a class="btn btn-primary" href="{{ route('admin.courses.create') }}">＋ 新增课程</a>
        </div>
    </section>

    <div class="glass card">
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr><th>#</th><th>课程</th><th>学分</th><th>授课教师</th><th>选课人数</th><th>权重（平时/期中/实验/期末）</th><th style="text-align:right;">操作</th></tr>
                </thead>
                <tbody>
                @forelse($courses as $course)
                    <tr>
                        <td class="num muted">{{ $course->id }}</td>
                        <td>
                            <div>{{ $course->name }}</div>
                            <div class="muted" style="font-size:12.5px;">
                                {{ $course->code ? $course->code . ' · ' : '' }}{{ $course->description }}
                            </div>
                        </td>
                        <td class="num">{{ rtrim(rtrim(number_format((float) $course->credit, 1), '0'), '.') }}</td>
                        <td>{{ $course->teacher?->name ?: '待安排' }}</td>
                        <td class="num">{{ $course->active_enrollments_count }}</td>
                        <td class="num muted" style="font-size:12.5px;">
                            {{ rtrim(rtrim(number_format($course->weightConfig()->usual, 2), '0'), '.') }} /
                            {{ rtrim(rtrim(number_format($course->weightConfig()->midterm, 2), '0'), '.') }} /
                            {{ rtrim(rtrim(number_format($course->weightConfig()->lab, 2), '0'), '.') }} /
                            {{ rtrim(rtrim(number_format($course->weightConfig()->final, 2), '0'), '.') }}
                        </td>
                        <td style="text-align:right;white-space:nowrap;">
                            <a class="btn-link" href="{{ route('admin.weights.edit', $course) }}">权重</a>
                            <span class="muted"> · </span>
                            <a class="btn-link" href="{{ route('admin.courses.edit', $course) }}">编辑</a>
                            <span class="muted"> · </span>
                            <form novalidate method="POST" action="{{ route('admin.courses.destroy', $course) }}" style="display:inline;"
                                  onsubmit="return armConfirm(this.querySelector('button'));">
                                @csrf
                                @method('DELETE')
                                <button class="btn-link" style="color:var(--danger);" type="submit"
                                        data-arm-label="确认删除？">删除</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="muted">还没有课程，点击右上角新增</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        {{ $courses->links() }}
    </div>
@endsection
