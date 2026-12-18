@extends('layouts.app')

@section('title', '工作量核算')

@section('content')
    <section class="glass hero">
        <h1>教学工作量核算</h1>
        <p class="sub">标准学时 = 周学时 × 16 周 × 课程系数；班级超过 60 人按每 20 人 +0.1 的合班系数上浮（上限 +0.5）</p>
        <form class="toolbar" method="GET" style="margin-top:10px">
            <select class="input" name="semester_id" onchange="this.form.submit()">
                @foreach($semesters as $item)
                    <option value="{{ $item->id }}" @selected($semester?->id === $item->id)>{{ $item->name }}</option>
                @endforeach
            </select>
        </form>
        <div class="grid grid-4" style="margin-top:12px">
            <div class="stat"><div class="num">{{ $totals['offerings'] }}</div><div class="muted">开课门次</div></div>
            <div class="stat"><div class="num">{{ $totals['hours'] }}</div><div class="muted">标准学时合计</div></div>
            <div class="stat"><div class="num">{{ $totals['students'] }}</div><div class="muted">选课学生</div></div>
            <div class="stat"><div class="num">{{ $totals['rooms'] }}</div><div class="muted">教室</div></div>
        </div>
    </section>

    @include('admin.ops._nav')

    <div class="glass card">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>教师</th><th>门次</th><th>周学时</th><th>学期学时</th><th>加权标准学时</th><th>覆盖学生</th></tr></thead>
                <tbody>
                @forelse($rows as $row)
                    <tr>
                        <td>{{ $row['teacher'] }}</td>
                        <td>{{ $row['offerings'] }}</td>
                        <td>{{ $row['weekly_periods'] }}</td>
                        <td>{{ $row['semester_periods'] }}</td>
                        <td><strong>{{ $row['weighted_hours'] }}</strong></td>
                        <td>{{ $row['students'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted">本学期还没有开课</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
