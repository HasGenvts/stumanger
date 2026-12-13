@extends('layouts.app')

@section('title', '录入成绩')

@section('content')
    <section class="glass hero">
        <h1>录入成绩</h1>
        <p class="sub">
            {{ $enrollment->student?->name }}
            <span class="muted">（{{ $enrollment->student?->student_no ?: '无学号' }}）</span>
            · {{ $enrollment->course?->name }}
        </p>
    </section>

    <div class="glass card">
        <form novalidate method="POST" action="{{ route('admin.scores.update', $enrollment) }}" class="form">
            @csrf
            @method('PUT')

            <div class="grid grid-2">
                <div class="field">
                    <label for="usual_score">平时成绩</label>
                    <input class="input" id="usual_score" name="usual_score" type="number" step="0.01" min="0" max="100"
                           value="{{ old('usual_score', $enrollment->usual_score) }}">
                </div>
                <div class="field">
                    <label for="midterm_score">期中成绩</label>
                    <input class="input" id="midterm_score" name="midterm_score" type="number" step="0.01" min="0" max="100"
                           value="{{ old('midterm_score', $enrollment->midterm_score) }}">
                </div>
                <div class="field">
                    <label for="lab_score">实验成绩</label>
                    <input class="input" id="lab_score" name="lab_score" type="number" step="0.01" min="0" max="100"
                           value="{{ old('lab_score', $enrollment->lab_score) }}">
                </div>
                <div class="field">
                    <label for="final_score">期末成绩</label>
                    <input class="input" id="final_score" name="final_score" type="number" step="0.01" min="0" max="100"
                           value="{{ old('final_score', $enrollment->final_score) }}">
                </div>
            </div>

            <p class="muted" style="margin:0;">
                当前总评：<strong class="{{ $enrollment->total_score !== null ? 'total' : 'muted' }}">{{ $enrollment->total_score ?? '未录入' }}</strong>
                —— 保存后按课程权重自动重算
            </p>

            <div class="form-actions">
                <button class="btn btn-primary" type="submit">保存成绩</button>
                <a class="btn" href="{{ route('admin.scores.index') }}">返回列表</a>
            </div>
        </form>
    </div>
@endsection
