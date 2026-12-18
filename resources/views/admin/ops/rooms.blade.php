@extends('layouts.app')

@section('title', '教室与排课冲突')

@section('content')
    <section class="glass hero">
        <h1>教室档案 · 排课冲突</h1>
        <p class="sub">同时检查教室、教师、班级三重冲突；只提示不自动排，改排课在「学期 / 开课」里做</p>
        <form class="toolbar" method="GET" style="margin-top:10px">
            <select class="input" name="semester_id" onchange="this.form.submit()">
                @foreach($semesters as $item)
                    <option value="{{ $item->id }}" @selected($semester?->id === $item->id)>{{ $item->name }}</option>
                @endforeach
            </select>
        </form>
    </section>

    @include('admin.ops._nav')

    <div class="split">
        <div class="glass card">
            <div class="card-title">教室（{{ $rooms->count() }}）</div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>教室</th><th>容量</th><th>操作</th></tr></thead>
                    <tbody>
                    @foreach($rooms as $room)
                        <tr>
                            <td>{{ $room->label() }}</td>
                            <td>{{ $room->capacity }}</td>
                            <td>
                                <form method="POST" action="{{ route('admin.rooms.destroy', $room) }}" onsubmit="return armConfirm(this.querySelector('button'));">@csrf @method('DELETE')
                                    <button class="btn btn-sm btn-danger" data-arm-label="确认删除？">删除</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="card-title" style="margin-top:18px">新增教室</div>
            <form method="POST" action="{{ route('admin.rooms.store') }}">
                @csrf
                <div class="field-grid">
                    <div class="field"><label>教室名</label><input class="input" name="name" placeholder="如 A101" required></div>
                    <div class="field"><label>楼栋</label><input class="input" name="building" placeholder="如 教学楼 A"></div>
                    <div class="field"><label>容量</label><input class="input" name="capacity" value="60" required></div>
                    <button class="btn btn-sm btn-primary">新增教室</button>
                </div>
            </form>
        </div>

        <div class="glass card">
            <div class="card-title">冲突检查</div>
            @if($conflicts === [])
                <div class="empty">本学期的排课没有检测到冲突</div>
            @else
                @foreach($offerings as $offering)
                    @if(! empty($conflicts[$offering->id]))
                        <div class="panel">
                            <div class="panel-title">{{ $offering->course?->name }}</div>
                            <div class="panel-meta">{{ $offering->schedule }} · {{ $offering->room?->label() ?: '未指定教室' }} · {{ $offering->teacher?->name }}</div>
                            <div class="panel-body">
                                @foreach($conflicts[$offering->id] as $issue)
                                    <div class="chip danger">{{ $issue }}</div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endforeach
            @endif
        </div>
    </div>
@endsection
