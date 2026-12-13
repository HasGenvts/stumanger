@extends('layouts.app')

@section('title', '成绩权重')

@section('content')
    <section class="glass hero">
        <h1>{{ $course->name }} · 成绩权重</h1>
        <p class="sub">四项权重之和必须等于 1；保存后该课程所有学生的总评会自动重算</p>
    </section>

    <div class="glass card">
        <form novalidate method="POST" action="{{ route('admin.weights.update', $course) }}" class="form">
            @csrf
            @method('PUT')

            <div class="grid grid-2">
                <div class="field">
                    <label for="usual">平时占比</label>
                    <input class="input" id="usual" name="usual" type="number" step="0.01" min="0" max="1"
                           value="{{ old('usual', $weights->usual) }}" required>
                </div>
                <div class="field">
                    <label for="midterm">期中占比</label>
                    <input class="input" id="midterm" name="midterm" type="number" step="0.01" min="0" max="1"
                           value="{{ old('midterm', $weights->midterm) }}" required>
                </div>
                <div class="field">
                    <label for="lab">实验占比</label>
                    <input class="input" id="lab" name="lab" type="number" step="0.01" min="0" max="1"
                           value="{{ old('lab', $weights->lab) }}" required>
                </div>
                <div class="field">
                    <label for="final">期末占比</label>
                    <input class="input" id="final" name="final" type="number" step="0.01" min="0" max="1"
                           value="{{ old('final', $weights->final) }}" required>
                </div>
            </div>

            <p class="muted" style="margin:0;">默认 0.2 / 0.2 / 0.2 / 0.4</p>

            <div class="form-actions">
                <button class="btn btn-primary" type="submit">保存并重算总评</button>
                <a class="btn" href="{{ route('admin.courses.index') }}">返回课程列表</a>
            </div>
        </form>
    </div>
@endsection
