@extends('layouts.app')

@section('title', '开课设置')

@section('content')
    <section class="glass hero">
        <h1>{{ $offering->course?->name }} · 开课设置</h1>
        <p class="sub">{{ $offering->semester?->name }} · 排课格式建议「周二 3-4 节 · 教学楼 A305」，系统靠它做冲突检测和课表</p>
    </section>

    <div class="split">
        <div class="glass card">
            <form method="POST" action="{{ route('admin.offerings.update', $offering) }}" novalidate class="form">
                @csrf
                @method('PUT')

                <div class="field">
                    <label for="teacher_id">授课教师</label>
                    <select class="input" id="teacher_id" name="teacher_id">
                        <option value="">待安排</option>
                        @foreach($teachers as $teacher)
                            <option value="{{ $teacher->id }}" @selected($offering->teacher_id === $teacher->id)>{{ $teacher->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="field">
                    <label for="schedule">上课时间与地点</label>
                    <input class="input" id="schedule" name="schedule" value="{{ $offering->schedule }}" placeholder="周二 3-4 节 · 教学楼 A305">
                </div>

                <div class="field">
                    <label for="capacity">容量（留空不限）</label>
                    <input class="input" id="capacity" name="capacity" type="number" min="1" max="500" value="{{ $offering->capacity }}">
                </div>

                <div class="grid grid-2">
                    <div class="field">
                        <label for="enroll_start">选课开始</label>
                        <input class="input" id="enroll_start" name="enroll_start" type="datetime-local"
                               value="{{ $offering->enroll_start?->format('Y-m-d\TH:i') }}">
                    </div>
                    <div class="field">
                        <label for="enroll_end">选课截止</label>
                        <input class="input" id="enroll_end" name="enroll_end" type="datetime-local"
                               value="{{ $offering->enroll_end?->format('Y-m-d\TH:i') }}">
                    </div>
                </div>

                <div class="field">
                    <label for="withdraw_end">退选截止（留空跟随选课截止）</label>
                    <input class="input" id="withdraw_end" name="withdraw_end" type="datetime-local"
                           value="{{ $offering->withdraw_end?->format('Y-m-d\TH:i') }}">
                </div>

                <div class="field">
                    <label for="status">开课状态</label>
                    <select class="input" id="status" name="status">
                        @foreach(\App\Models\CourseOffering::STATUS_LABELS as $value => $label)
                            @continue($value === 'archived')
                            <option value="{{ $value }}" @selected($offering->status === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-actions">
                    <button class="btn btn-primary" type="submit">保存设置</button>
                    <a class="btn" href="{{ route('admin.semesters.index', ['semester_id' => $offering->semester_id]) }}">返回</a>
                </div>
            </form>
        </div>

        <div class="glass card">
            <div class="card-title"><h2>当前情况</h2></div>
            <table class="table">
                <tr><td class="muted">权重</td><td>平时 {{ $weights->usual }} / 期中 {{ $weights->midterm }} / 实验 {{ $weights->lab }} / 期末 {{ $weights->final }}</td></tr>
                <tr><td class="muted">选课人数</td><td>{{ $offering->activeEnrollments()->count() }}{{ $offering->capacity ? ' / ' . $offering->capacity : '' }}</td></tr>
                <tr><td class="muted">成绩进度</td><td>{{ $offering->gradeProgress()['filled'] }} / {{ $offering->gradeProgress()['total'] }} 已录</td></tr>
                <tr><td class="muted">状态</td><td><span class="chip info">{{ $offering->statusLabel() }}</span></td></tr>
            </table>
            <div style="display:flex;flex-direction:column;gap:10px;margin-top:16px;">
                <a class="btn btn-sm" href="{{ route('admin.weights.edit', $offering->course) }}">调整成绩权重</a>
                <a class="btn btn-sm" href="{{ route('exports.scores', $offering) }}">导出成绩册</a>
                <a class="btn btn-sm" href="{{ route('exports.roster', $offering) }}">导出名单</a>
                @if($offering->activeEnrollments()->where('score_status', 'submitted')->exists())
                    <form method="POST" action="{{ route('admin.grades.publish', $offering) }}" novalidate>
                        @csrf
                        <button class="btn btn-sm btn-primary" type="submit" style="width:100%;">发布成绩</button>
                    </form>
                @endif
                @if($offering->activeEnrollments()->where('score_status', 'published')->exists())
                    <form method="POST" action="{{ route('admin.grades.unpublish', $offering) }}" novalidate
                          onsubmit="return armConfirm(this.querySelector('button'));">
                        @csrf
                        <button class="btn btn-sm btn-danger" type="submit" data-arm-label="确认撤回？学生将看不到成绩" style="width:100%;">撤回成绩发布</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
@endsection
