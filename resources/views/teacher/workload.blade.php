@extends('layouts.app')

@section('title', '我的工作量')

@section('content')
    <section class="glass hero">
        <h1>我的教学工作量</h1>
        <p class="sub">{{ $semester?->name }} · 周 {{ $weekly }} 学时，学期标准学时约 {{ rtrim(rtrim(number_format($total, 1), '0'), '.') }}（已乘课程系数）</p>
    </section>

    <div class="glass card">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>课程</th><th>周学时</th><th>系数</th><th>学生数</th><th>标准学时</th></tr></thead>
                <tbody>
                @forelse($rows as $row)
                    <tr>
                        <td>{{ $row['course'] }}</td>
                        <td>{{ $row['periods'] }}</td>
                        <td>{{ $row['coefficient'] }}</td>
                        <td>{{ $row['students'] }}</td>
                        <td><strong>{{ $row['hours'] }}</strong></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muted">本学期还没有排课</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
