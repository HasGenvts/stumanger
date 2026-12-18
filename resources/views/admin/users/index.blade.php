@extends('layouts.app')

@section('title', '账号管理')

@section('content')
    <section class="glass hero">
        <h1>账号管理</h1>
        <p class="sub">学生自助注册已关闭；教务建号与批量导入都在这里，初始密码 {{ $defaultPassword }}</p>
    </section>

    <div class="toolbar">
        <form novalidate method="GET" action="{{ route('admin.users.index') }}" class="toolbar" style="margin:0;">
            <div class="field">
                <label for="q">关键字</label>
                <input class="input" id="q" name="q" value="{{ $keyword }}" placeholder="姓名 / 账号 / 学号">
            </div>
            <div class="field">
                <label for="role">角色</label>
                <select class="input" id="role" name="role">
                    <option value="">全部</option>
                    @foreach($roles as $role)
                        <option value="{{ $role->slug }}" @selected($roleSlug === $role->slug)>{{ $role->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="status">状态</label>
                <select class="input" id="status" name="status">
                    <option value="">全部</option>
                    <option value="inactive" @selected($status === 'inactive')>已停用</option>
                    <option value="locked" @selected($status === 'locked')>登录锁定</option>
                </select>
            </div>
            <button class="btn" type="submit">筛选</button>
        </form>
        <span class="spacer"></span>
        <a class="btn btn-primary" href="{{ route('admin.users.create') }}">＋ 新建账号</a>
    </div>

    <div class="split" style="margin-bottom:18px;">
        <div class="glass card">
            <div class="card-title">
                <h2>账号列表</h2>
                <span class="muted" style="font-size:13px;">共 {{ $users->total() }} 个</span>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                    <tr><th>姓名</th><th>账号</th><th>角色</th><th>学号 / 班级</th><th>状态</th><th style="text-align:right;">操作</th></tr>
                    </thead>
                    <tbody>
                    @forelse($users as $item)
                        <tr>
                            <td>{{ $item->name }}</td>
                            <td class="num muted">{{ $item->username }}</td>
                            <td><span class="badge {{ $item->role?->slug }}">{{ $item->role?->name }}</span></td>
                            <td class="muted">{{ $item->student_no ?: '—' }}{{ $item->class_name ? ' · ' . $item->class_name : '' }}</td>
                            <td>
                                @if(! $item->is_active)<span class="chip danger">已停用</span>@endif
                                @if($item->isLocked())<span class="chip warn">锁定中</span>@endif
                                @if($item->must_change_password)<span class="chip info">待改密</span>@endif
                                @if($item->is_active && ! $item->isLocked() && ! $item->must_change_password)<span class="chip ok">正常</span>@endif
                            </td>
                            <td style="text-align:right; white-space:nowrap;">
                                <a class="btn-link" href="{{ route('admin.users.edit', $item) }}">编辑</a>
                                @if($item->isLocked())
                                    <form class="inline-form" method="POST" action="{{ route('admin.users.unlock', $item) }}" style="margin-left:8px;">
                                        @csrf
                                        <button class="btn-link" type="submit">解锁</button>
                                    </form>
                                @endif
                                @if($item->id !== auth()->id())
                                    <form class="inline-form" method="POST" action="{{ route('admin.users.destroy', $item) }}" style="margin-left:8px;"
                                          onsubmit="return armConfirm(this.querySelector('button'));">
                                        @csrf @method('DELETE')
                                        <button class="btn-link" type="submit" data-arm-label="确认删除？">删除</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty">没有匹配的账号</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $users->links() }}
        </div>

        <div class="glass card">
            <div class="card-title"><h2>批量导入</h2></div>
            <form method="POST" action="{{ route('admin.users.import') }}" novalidate class="form">
                @csrf
                <div class="field">
                    <label for="rows">每行：账号,姓名,角色,学号,班级（角色可写 学生/教师/管理员）</label>
                    <textarea class="input" id="rows" name="rows" rows="8" placeholder="s1004,张三,学生,1004,软件工程1班&#10;t1005,李四,教师,,,"></textarea>
                </div>
                <div class="form-actions">
                    <button class="btn btn-primary" type="submit">导入建号</button>
                </div>
            </form>
            <p class="muted" style="font-size:12.5px;margin-top:12px;">
                导入的账号初始密码 {{ $defaultPassword }}，首次登录会强制改密；重复账号或学号会被跳过并在顶部提示。
            </p>
        </div>
    </div>
@endsection
