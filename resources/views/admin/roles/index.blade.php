@extends('layouts.app')

@section('title', '角色权限')

@section('content')
    <section class="glass hero">
        <h1>角色权限</h1>
        <p class="sub">按权限点授权，管理员固定拥有全部权限；改完立即生效</p>
    </section>

    <div class="glass card">
        <div class="table-wrap">
            <table class="matrix">
                <thead>
                <tr>
                    <th>权限点</th>
                    @foreach($roles as $role)
                        <th class="c">{{ $role->name }}</th>
                    @endforeach
                </tr>
                </thead>
                <tbody>
                @foreach($permissions as $key => $label)
                    <tr>
                        <td>{{ $label }}<div class="muted" style="font-size:12px;">{{ $key }}</div></td>
                        @foreach($roles as $role)
                            @php($checked = in_array($key, $effective[$role->id] ?? [], true) || $role->slug === 'admin')
                            <td class="c">
                                <input type="checkbox" @disabled($role->slug === 'admin') @checked($checked)
                                       form="role-form-{{ $role->id }}" name="permissions[]" value="{{ $key }}"
                                       @if($role->slug === 'admin') title="管理员固定全选" @endif>
                            </td>
                        @endforeach
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div style="display:flex;gap:12px;margin-top:18px;flex-wrap:wrap;">
            @foreach($roles as $role)
                @continue($role->slug === 'admin')
                <form id="role-form-{{ $role->id }}" method="POST" action="{{ route('admin.roles.update', $role) }}" novalidate>
                    @csrf @method('PUT')
                    <button class="btn btn-sm" type="submit">保存「{{ $role->name }}」</button>
                </form>
            @endforeach
        </div>
        <p class="muted" style="font-size:12.5px;margin-top:12px;">
            提示：同一个复选框同时属于它所在的表单，保存时只提交该角色的勾选项。
        </p>
    </div>
@endsection
