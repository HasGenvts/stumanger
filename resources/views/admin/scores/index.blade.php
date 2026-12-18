@extends('layouts.app')

@section('title', '成绩管理')

@section('content')
    <section class="glass hero">
        <h1>成绩管理</h1>
        <p class="sub">{{ $semester->name }} · 总评由系统按权重计算；发布后学生才可见，代退需填原因</p>
    </section>

    <div class="glass card">
        <form novalidate method="GET" action="{{ route('admin.scores.index') }}" class="toolbar">
            <div class="field" style="min-width:200px;">
                <label for="q">学生 / 学号</label>
                <input class="input" id="q" name="q" value="{{ $keyword }}" placeholder="姓名或学号">
            </div>
            <div class="field">
                <label for="course_id">课程</label>
                <select class="input" id="course_id" name="course_id">
                    <option value="">全部课程</option>
                    @foreach($courses as $course)
                        <option value="{{ $course->id }}" @selected($courseId === $course->id)>{{ $course->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="status">发布状态</label>
                <select class="input" id="status" name="status">
                    <option value="">全部</option>
                    <option value="draft" @selected($status === 'draft')>未提交</option>
                    <option value="submitted" @selected($status === 'submitted')>待发布</option>
                    <option value="published" @selected($status === 'published')>已发布</option>
                </select>
            </div>
            <button class="btn" type="submit">筛选</button>
            <a class="btn" href="{{ route('admin.scores.index') }}">重置</a>
        </form>

        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>学生</th><th>学号</th><th>课程</th>
                    <th>平时</th><th>期中</th><th>实验</th><th>期末</th><th>总评</th>
                    <th>状态</th><th style="text-align:right;">操作</th>
                </tr>
                </thead>
                <tbody>
                @forelse($enrollments as $item)
                    <tr>
                        <td>{{ $item->student?->name }}
                            @if($item->isWithdrawn())<span class="chip danger">已退选</span>@endif
                        </td>
                        <td class="num muted">{{ $item->student?->student_no ?: '—' }}</td>
                        <td>{{ $item->course?->name }}</td>
                        <td class="num">{{ $item->usual_score ?? '—' }}</td>
                        <td class="num">{{ $item->midterm_score ?? '—' }}</td>
                        <td class="num">{{ $item->lab_score ?? '—' }}</td>
                        <td class="num">{{ $item->final_score ?? '—' }}</td>
                        <td class="num {{ $item->total_score !== null ? 'total' : 'muted' }}">
                            {{ $item->total_score ?? '未录入' }}
                        </td>
                        <td>
                            <span class="chip {{ $item->score_status === 'published' ? 'ok' : ($item->score_status === 'submitted' ? 'warn' : '') }}">
                                {{ $item->scoreStatusLabel() }}
                            </span>
                        </td>
                        <td style="text-align:right; white-space:nowrap;">
                            @unless($item->isPublished())
                                <a class="btn-link" href="{{ route('admin.scores.edit', $item) }}">录入 / 修改</a>
                            @endunless
                            @unless($item->isWithdrawn())
                                <form class="inline-form" method="POST" action="{{ route('admin.scores.withdraw', $item) }}" novalidate
                                      style="margin-left:10px;">
                                    @csrf
                                    <input class="input input-note" name="reason" placeholder="代退原因" required>
                                    <button class="btn btn-sm btn-danger" type="submit">代退</button>
                                </form>
                            @endunless
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="empty">没有匹配的记录</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        {{ $enrollments->links() }}
    </div>
@endsection
