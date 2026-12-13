@extends('layouts.app')

@section('title', '新增课程')

@section('content')
    <section class="glass hero">
        <h1>新增课程</h1>
        <p class="sub">新课程会自动带上 20/20/20/40 的默认权重，可稍后在「权重」里调整</p>
    </section>

    <div class="glass card">
        <form novalidate method="POST" action="{{ route('admin.courses.store') }}">
            @csrf
            @include('admin.courses.form', ['submitText' => '创建课程'])
        </form>
    </div>
@endsection
