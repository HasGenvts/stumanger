@extends('layouts.app')

@section('title', '考试安排')

@section('content')
    <section class="glass hero">
        <h1>考试安排</h1>
        <p class="sub">安排考试时间、考场与监考，系统自动检出「同考场同时段」「同监考同时段」冲突</p>
        <form class="toolbar" method="GET" style="margin-top:10px">
            <select class="input" name="semester_id" onchange="this.form.submit()">
                @foreach($semesters as $item)
                    <option value="{{ $item->id }}" @selected($semester?->id === $item->id)>{{ $item->name }}</option>
                @endforeach
            </select>
        </form>
    </section>

    @include('admin.ops._nav')

    @if($conflicts)
        <div class="glass card" style="margin-bottom:12px">
            <div class="card-title">冲突提示</div>
            @foreach($conflicts as $issue)<div class="chip danger" style="margin:4px 0">{{ $issue }}</div>@endforeach
        </div>
    @endif

    <div class="split">
        <div class="glass card">
            <div class="card-title">考试列表</div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>日期</th><th>时段</th><th>课程</th><th>考场</th><th>监考</th><th>操作</th></tr></thead>
                    <tbody>
                    @forelse($exams as $exam)
                        <tr>
                            <td>{{ $exam->exam_date?->format('m-d') }}</td>
                            <td>{{ $exam->starts_at }}–{{ $exam->ends_at }}</td>
                            <td>{{ $exam->offering?->course?->name }}</td>
                            <td>{{ $exam->room?->label() ?: '—' }}</td>
                            <td>{{ $exam->invigilator?->name ?: '—' }}</td>
                            <td>
                                <form method="POST" action="{{ route('admin.exams.destroy', $exam) }}" onsubmit="return armConfirm(this.querySelector('button'));">@csrf @method('DELETE')
                                    <button class="btn btn-sm btn-danger" data-arm-label="确认删除？">删除</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="muted">本学期还没有安排考试</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="glass card">
            <div class="card-title">新增考试</div>
            <form class="form" method="POST" action="{{ route('admin.exams.store') }}">
                @csrf
                <div class="field"><label>课程</label>
                    <select class="input" name="offering_id">
                        @foreach($offerings as $offering)<option value="{{ $offering->id }}">{{ $offering->course?->name }}（{{ $offering->schedule }}）</option>@endforeach
                    </select>
                </div>
                <div class="field"><label>日期 / 时段</label>
                    <div class="toolbar">
                        <input class="input" type="date" name="exam_date" value="{{ now()->addWeeks(8)->toDateString() }}" required>
                        <input class="input" style="max-width:100px" type="time" name="starts_at" value="09:00" required>
                        <input class="input" style="max-width:100px" type="time" name="ends_at" value="11:00" required>
                    </div>
                </div>
                <div class="field"><label>考场 / 监考</label>
                    <div class="toolbar">
                        <select class="input" name="room_id"><option value="">不指定</option>
                            @foreach($rooms as $room)<option value="{{ $room->id }}">{{ $room->label() }}</option>@endforeach
                        </select>
                        <select class="input" name="invigilator_id"><option value="">不指定</option>
                            @foreach($teachers as $teacher)<option value="{{ $teacher->id }}">{{ $teacher->name }}</option>@endforeach
                        </select>
                    </div>
                </div>
                <div class="field"><label>备注</label><input class="input" name="note" placeholder="如 闭卷 / 允许计算器"></div>
                <div class="form-actions"><button class="btn btn-primary">安排考试</button></div>
            </form>
        </div>
    </div>
@endsection
