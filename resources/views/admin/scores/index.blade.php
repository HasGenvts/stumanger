@extends('layouts.app')

@section('title', '成绩管理')

@section('content')
    <section class="glass hero">
        <h1>成绩管理</h1>
        <p class="sub">全部选课与成绩；总评由系统按课程权重自动计算，不需要手工填写</p>
    </section>

    <div class="glass card">
        <form novalidate method="GET" action="{{ route('admin.scores.index') }}" style="display:flex;gap:12px;align-items:end;margin-bottom:18px;flex-wrap:wrap;">
            <div class="field" style="min-width:220px;">
                <label for="course_id">按课程筛选</label>
                <select class="input" id="course_id" name="course_id">
                    <option value="">全部课程</option>
                    @foreach($courses as $course)
                        <option value="{{ $course->id }}" @selected($courseId === $course->id)>{{ $course->name }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn" type="submit">筛选</button>
            @if($courseId)
                <a class="btn" href="{{ route('admin.scores.index') }}">清除</a>
            @endif
        </form>

        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>学生</th><th>学号</th><th>课程</th>
                    <th>平时</th><th>期中</th><th>实验</th><th>期末</th><th>总评</th><th style="text-align:right;">操作</th>
                </tr>
                </thead>
                <tbody>
                @forelse($enrollments as $item)
                    <tr>
                        <td>{{ $item->student?->name }}</td>
                        <td class="num muted">{{ $item->student?->student_no ?: '—' }}</td>
                        <td>{{ $item->course?->name }}</td>
                        <td class="num">{{ $item->usual_score ?? '—' }}</td>
                        <td class="num">{{ $item->midterm_score ?? '—' }}</td>
                        <td class="num">{{ $item->lab_score ?? '—' }}</td>
                        <td class="num">{{ $item->final_score ?? '—' }}</td>
                        <td class="num {{ $item->total_score !== null ? 'total' : 'muted' }}">
                            {{ $item->total_score ?? '未录入' }}
                        </td>
                        <td style="text-align:right;">
                            <a class="btn-link" href="{{ route('admin.scores.edit', $item) }}">录入 / 修改</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="muted">没有匹配的记录</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        {{ $enrollments->links() }}
    </div>
@endsection
