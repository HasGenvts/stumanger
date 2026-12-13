@extends('layouts.app')

@section('title', '编辑课程')

@section('content')
    <section class="glass hero">
        <h1>编辑课程</h1>
        <p class="sub">修改课程名称、授课教师或简介</p>
    </section>

    <div class="glass card">
        <form novalidate method="POST" action="{{ route('admin.courses.update', $course) }}">
            @csrf
            @method('PUT')
            @include('admin.courses.form', ['submitText' => '保存修改'])
        </form>
    </div>
@endsection
