@extends('layouts.app')

@section('title', '回收站')

@section('content')
    <section class="glass hero">
        <h1>回收站</h1>
        <p class="sub">课程与账号删除后先进这里，可恢复；彻底删除不可撤销</p>
    </section>

    <div class="grid grid-2">
        <div class="glass card">
            <div class="card-title"><h2>课程（{{ $courses->count() }}）</h2></div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>课程</th><th>教师</th><th>删除时间</th><th style="text-align:right;">操作</th></tr></thead>
                    <tbody>
                    @forelse($courses as $course)
                        <tr>
                            <td>{{ $course->name }}<div class="muted" style="font-size:12px;">{{ $course->code }}</div></td>
                            <td class="muted">{{ $course->teacher?->name ?: '—' }}</td>
                            <td class="muted">{{ $course->deleted_at?->format('m-d H:i') }}</td>
                            <td style="text-align:right; white-space:nowrap;">
                                <form class="inline-form" method="POST" action="{{ route('admin.trash.restore', ['course', $course->id]) }}">
                                    @csrf
                                    <button class="btn-link" type="submit">恢复</button>
                                </form>
                                <form class="inline-form" method="POST" action="{{ route('admin.trash.purge', ['course', $course->id]) }}" style="margin-left:8px;"
                                      onsubmit="return armConfirm(this.querySelector('button'));">
                                    @csrf @method('DELETE')
                                    <button class="btn-link" type="submit" data-arm-label="彻底删除？">彻底删除</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty">回收站里没有课程</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="glass card">
            <div class="card-title"><h2>账号（{{ $users->count() }}）</h2></div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>姓名</th><th>账号</th><th>角色</th><th>删除时间</th><th style="text-align:right;">操作</th></tr></thead>
                    <tbody>
                    @forelse($users as $user)
                        <tr>
                            <td>{{ $user->name }}</td>
                            <td class="num muted">{{ $user->username }}</td>
                            <td class="muted">{{ $user->role?->name }}</td>
                            <td class="muted">{{ $user->deleted_at?->format('m-d H:i') }}</td>
                            <td style="text-align:right; white-space:nowrap;">
                                <form class="inline-form" method="POST" action="{{ route('admin.trash.restore', ['user', $user->id]) }}">
                                    @csrf
                                    <button class="btn-link" type="submit">恢复</button>
                                </form>
                                <form class="inline-form" method="POST" action="{{ route('admin.trash.purge', ['user', $user->id]) }}" style="margin-left:8px;"
                                      onsubmit="return armConfirm(this.querySelector('button'));">
                                    @csrf @method('DELETE')
                                    <button class="btn-link" type="submit" data-arm-label="彻底删除？">彻底删除</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty">回收站里没有账号</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
