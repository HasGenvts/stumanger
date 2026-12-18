@extends('layouts.app')

@section('title', $user->exists ? '编辑账号' : '新建账号')

@section('content')
    <section class="glass hero">
        <h1>{{ $user->exists ? '编辑账号 · ' . $user->username : '新建账号' }}</h1>
        <p class="sub">新建或不填密码时使用初始密码 {{ $defaultPassword }}，并要求本人首次登录改密</p>
    </section>

    <div class="glass card" style="max-width:720px;">
        <form method="POST" novalidate class="form"
              action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}">
            @csrf
            @if($user->exists) @method('PUT') @endif

            @unless($user->exists)
                <div class="field">
                    <label for="username">登录账号</label>
                    <input class="input" id="username" name="username" value="{{ old('username') }}" required>
                </div>
            @endunless

            <div class="field">
                <label for="name">姓名</label>
                <input class="input" id="name" name="name" value="{{ old('name', $user->name) }}" required>
            </div>

            <div class="field">
                <label for="role_id">角色</label>
                <select class="input" id="role_id" name="role_id" required>
                    @foreach($roles as $role)
                        <option value="{{ $role->id }}" @selected((int) old('role_id', $user->role_id) === $role->id)>{{ $role->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-2">
                <div class="field">
                    <label for="student_no">学号（学生必填）</label>
                    <input class="input" id="student_no" name="student_no" value="{{ old('student_no', $user->student_no) }}">
                </div>
                <div class="field">
                    <label for="class_name">班级</label>
                    <input class="input" id="class_name" name="class_name" value="{{ old('class_name', $user->class_name) }}">
                </div>
            </div>

            <div class="field">
                <label for="password">{{ $user->exists ? '重置密码（留空不改）' : '初始密码（留空用默认）' }}</label>
                <input class="input" id="password" name="password" type="text" placeholder="至少 8 位，含字母和数字">
            </div>

            <label class="muted" style="font-size:13px;display:flex;gap:8px;align-items:center;">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active ?? true))> 账号启用中
            </label>

            <div class="form-actions">
                <button class="btn btn-primary" type="submit">保存</button>
                <a class="btn" href="{{ route('admin.users.index') }}">返回列表</a>
            </div>
        </form>
    </div>
@endsection
