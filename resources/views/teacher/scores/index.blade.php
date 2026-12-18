@extends('layouts.app')

@section('title', $course->name . ' · 成绩录入')

@section('content')
    <section class="glass hero">
        <h1>{{ $course->name }} · 成绩录入</h1>
        <p class="sub">
            {{ $offering->semester?->name }} · 权重 平时 {{ $weights->usual }} / 期中 {{ $weights->midterm }} / 实验 {{ $weights->lab }} / 期末 {{ $weights->final }}
            · 当前状态 <span class="chip {{ $offering->status === 'graded' ? 'ok' : 'info' }}">{{ $offering->statusLabel() }}</span>
        </p>
    </section>

    <div class="grid grid-4" style="margin-bottom:22px;">
        <div class="glass stat">
            <div class="label">在册学生</div>
            <div class="value">{{ $progress['total'] }}</div>
        </div>
        <div class="glass stat">
            <div class="label">已录总评</div>
            <div class="value">{{ $progress['filled'] }}</div>
            <div class="hint">{{ $progress['percent'] }}% 完成</div>
        </div>
        <div class="glass stat">
            <div class="label">待发布</div>
            <div class="value">{{ $progress['submitted'] }}</div>
            <div class="hint">已提交，等教务发布</div>
        </div>
        <div class="glass stat">
            <div class="label">已发布</div>
            <div class="value">{{ $progress['published'] }}</div>
            <div class="hint">学生已可见</div>
        </div>
    </div>

    <div class="toolbar">
        <a class="btn btn-sm" href="{{ route('exports.scores', $offering) }}">导出成绩册</a>
        <a class="btn btn-sm" href="{{ route('exports.roster', $offering) }}">导出名单</a>
        <span class="spacer"></span>
        <form method="POST" action="{{ route('teacher.scores.submit', $course) }}" novalidate
              onsubmit="return armConfirm(this.querySelector('button'));">
            @csrf
            <button class="btn btn-sm btn-primary" type="submit" data-arm-label="确认提交整班成绩？"
                    @disabled(! $offering->canEnterGrades())>提交整班成绩</button>
        </form>
    </div>

    @unless($offering->canEnterGrades())
        <div class="alert alert-err">
            当前阶段是「{{ $offering->statusLabel() }}」，成绩已锁定不能修改。需要改分请联系教务撤回发布或恢复学期。
        </div>
    @endunless

    <form method="POST" action="{{ route('teacher.scores.bulk', $course) }}" novalidate class="glass card">
        @csrf
        <div class="card-title">
            <h2>整班成绩表</h2>
            <span class="muted" style="font-size:13px;">四项都填好才会算总评，改完点底部保存</span>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>学生</th><th>学号</th><th>平时</th><th>期中</th><th>实验</th><th>期末</th>
                    <th>总评</th><th>状态</th><th>标记</th>
                </tr>
                </thead>
                <tbody>
                @forelse($enrollments as $item)
                    @php($locked = $item->isLocked())
                    <tr>
                        <td>{{ $item->student?->name }}</td>
                        <td class="num muted">{{ $item->student?->student_no ?: '—' }}</td>
                        @foreach(['usual_score', 'midterm_score', 'lab_score', 'final_score'] as $field)
                            <td>
                                <input class="input input-score" type="number" step="0.5" min="0" max="100"
                                       name="rows[{{ $item->id }}][{{ $field }}]"
                                       value="{{ $item->{$field} }}" aria-label="{{ $item->student?->name }} {{ $field }}"
                                       @disabled($locked)>
                            </td>
                        @endforeach
                        <td class="num {{ $item->total_score !== null ? 'total' : 'muted' }}" data-row-total="{{ $item->id }}">
                            {{ $item->total_score ?? '未录入' }}
                        </td>
                        <td>
                            <span class="chip {{ $item->score_status === 'published' ? 'ok' : ($item->score_status === 'submitted' ? 'warn' : '') }}">
                                {{ $item->scoreStatusLabel() }}
                            </span>
                            @if($item->isWithdrawn())<span class="chip danger">已退选</span>@endif
                        </td>
                        <td>
                            <select class="input input-score" name="rows[{{ $item->id }}][score_note]" @disabled($locked)>
                                <option value="">正常</option>
                                @foreach($notes as $value => $label)
                                    <option value="{{ $value }}" @selected($item->score_note === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="empty">还没有学生选这门课</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="form-actions">
            <button class="btn btn-primary" type="submit" @disabled(! $offering->canEnterGrades())>保存全部</button>
            <span class="muted" style="font-size:13px;">提交后成绩进入待发布，学生仍看不到，教务发布后才生效</span>
        </div>
    </form>

    <div class="glass card" style="margin-top:18px;">
        <div class="card-title">
            <h2>批量粘贴导入</h2>
            <span class="muted" style="font-size:13px;">每行：学号 平时 期中 实验 期末</span>
        </div>
        <form method="POST" action="{{ route('teacher.scores.import', $course) }}" novalidate class="form">
            @csrf
            <div class="field">
                <label for="rows_text">从 Excel 复制一列学号 + 四列分数，直接粘贴</label>
                <textarea class="input" id="rows_text" name="rows_text" rows="5" placeholder="1001 90 85 88 92&#10;1002 78 80 76 85"></textarea>
            </div>
            <div class="form-actions">
                <button class="btn" type="submit" @disabled(! $offering->canEnterGrades())>导入填表</button>
            </div>
        </form>
    </div>

    @if($enrollments->filter(fn ($e) => $e->isWithdrawn())->isNotEmpty() || $enrollments->where('score_status', 'published')->isNotEmpty())
        <div class="glass card" style="margin-top:18px;">
            <div class="card-title"><h2>成绩变动记录</h2></div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>学生</th><th>字段</th><th>原值</th><th>新值</th><th>原因</th><th>时间</th></tr></thead>
                    <tbody>
                    @php($logs = \App\Models\ScoreLog::with(['enrollment.student', 'user'])->whereIn('enrollment_id', $enrollments->pluck('id'))->latest('id')->limit(20)->get())
                    @forelse($logs as $log)
                        <tr>
                            <td>{{ $log->enrollment?->student?->name }}</td>
                            <td class="muted">{{ $log->fieldLabel() }}</td>
                            <td class="num">{{ $log->valueLabel($log->old_value) }}</td>
                            <td class="num">{{ $log->valueLabel($log->new_value) }}</td>
                            <td class="muted">{{ $log->reason ?: '—' }}</td>
                            <td class="muted">{{ $log->created_at?->format('m-d H:i') }} · {{ $log->user?->name }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty">还没有改动记录</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
