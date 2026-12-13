@extends('layouts.app')

@section('title', $course->name . ' · 成绩录入')

@section('content')
    <section class="glass hero">
        <h1>{{ $course->name }} · 成绩录入</h1>
        <p class="sub">
            共 {{ $enrollments->count() }} 名学生 · 权重
            平时 {{ $weights->usual }} / 期中 {{ $weights->midterm }} / 实验 {{ $weights->lab }} / 期末 {{ $weights->final }}
        </p>
    </section>

    <div class="glass card">
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>学生</th><th>学号</th><th>平时</th><th>期中</th><th>实验</th><th>期末</th><th>总评</th><th style="text-align:right;">操作</th>
                </tr>
                </thead>
                <tbody>
                @forelse($enrollments as $item)
                    @php($formId = 'score-form-' . $item->id)
                    <tr>
                        <td>{{ $item->student?->name }}</td>
                        <td class="num muted">{{ $item->student?->student_no ?: '—' }}</td>
                        {{-- 每个输入框通过 form 属性关联到同一行的表单，避免 form 跨 td 的非法结构 --}}
                        <td>
                            <input form="{{ $formId }}" class="input input-score" name="usual_score" type="number" step="0.01" min="0" max="100"
                                   value="{{ $item->usual_score }}" placeholder="平时" aria-label="平时成绩">
                        </td>
                        <td>
                            <input form="{{ $formId }}" class="input input-score" name="midterm_score" type="number" step="0.01" min="0" max="100"
                                   value="{{ $item->midterm_score }}" placeholder="期中" aria-label="期中成绩">
                        </td>
                        <td>
                            <input form="{{ $formId }}" class="input input-score" name="lab_score" type="number" step="0.01" min="0" max="100"
                                   value="{{ $item->lab_score }}" placeholder="实验" aria-label="实验成绩">
                        </td>
                        <td>
                            <input form="{{ $formId }}" class="input input-score" name="final_score" type="number" step="0.01" min="0" max="100"
                                   value="{{ $item->final_score }}" placeholder="期末" aria-label="期末成绩">
                        </td>
                        <td class="num {{ $item->total_score !== null ? 'total' : 'muted' }}" data-total>
                            {{ $item->total_score ?? '未录入' }}
                        </td>
                        <td style="text-align:right;">
                            <form id="{{ $formId }}" method="POST"
                                  action="{{ route('teacher.scores.update', [$course, $item]) }}" novalidate>
                                @csrf
                                @method('PUT')
                                <button class="btn btn-sm btn-primary" type="submit">保存</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="muted">还没有学生选这门课</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <p class="muted" style="margin-top:16px;font-size:13px;">
            提示：四项成绩都填好后总评才会计算，任一项为空视为尚未完成。
        </p>
    </div>
@endsection