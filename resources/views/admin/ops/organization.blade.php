@extends('layouts.app')

@section('title', '组织与培养方案')

@section('content')
    <section class="glass hero">
        <h1>组织与培养方案</h1>
        <p class="sub">学校 → 院系 → 专业 → 年级培养方案，毕业审核按方案里的分类学分逐项比对</p>
        <div class="grid grid-3" style="margin-top:14px">
            <div class="stat"><div class="num">{{ $counts['students'] }}</div><div class="muted">在册学生</div></div>
            <div class="stat"><div class="num">{{ $counts['majors'] }}</div><div class="muted">专业</div></div>
            <div class="stat"><div class="num">{{ $counts['programs'] }}</div><div class="muted">培养方案</div></div>
        </div>
    </section>

    @include('admin.ops._nav')

    <div class="split">
        <div class="glass card">
            <div class="card-title">组织树</div>
            @foreach($schools as $school)
                <div style="margin-bottom:14px">
                    <span class="chip ok">{{ $school->name }} · {{ $school->code }}</span>
                    @foreach($school->departments as $dept)
                        <div style="margin:8px 0 0 14px">
                            <strong>{{ $dept->name }}</strong> <span class="muted">({{ $dept->code }})</span>
                            @foreach($dept->majors as $major)
                                <div class="muted" style="margin-left:14px">· {{ $major->name }}（{{ $major->code }}，{{ $major->duration_years }} 年）</div>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            @endforeach

            <div class="card-title" style="margin-top:18px">新建组织</div>
            <form method="POST" action="{{ route('admin.org.schools.store') }}">
                @csrf
                <div class="field-grid">
                    <div class="field"><label>学校名称</label><input class="input" name="name" placeholder="如 示例大学" required></div>
                    <div class="field"><label>学校编码</label><input class="input" name="code" placeholder="如 DEMO" required></div>
                    <button class="btn btn-sm btn-primary">新增学校</button>
                </div>
            </form>
            <form method="POST" action="{{ route('admin.org.departments.store') }}" style="margin-top:12px">
                @csrf
                <div class="field-grid">
                    <div class="field"><label>所属学校</label>
                        <select class="input" name="school_id">
                            @foreach($schools as $school)<option value="{{ $school->id }}">{{ $school->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="field"><label>院系名称</label><input class="input" name="name" placeholder="如 计算机学院" required></div>
                    <div class="field"><label>院系编码</label><input class="input" name="code" placeholder="如 CS" required></div>
                    <button class="btn btn-sm btn-primary">新增院系</button>
                </div>
            </form>
            <form method="POST" action="{{ route('admin.org.majors.store') }}" style="margin-top:12px">
                @csrf
                <div class="field-grid">
                    <div class="field"><label>所属院系</label>
                        <select class="input" name="department_id">
                            @foreach($schools as $school)
                                @foreach($school->departments as $dept)<option value="{{ $dept->id }}">{{ $dept->name }}</option>@endforeach
                            @endforeach
                        </select>
                    </div>
                    <div class="field"><label>专业名称</label><input class="input" name="name" placeholder="如 软件工程" required></div>
                    <div class="field"><label>专业编码</label><input class="input" name="code" placeholder="如 SE" required></div>
                    <button class="btn btn-sm btn-primary">新增专业</button>
                </div>
            </form>
        </div>

        <div class="glass card">
            <div class="card-title">培养方案</div>
            @foreach($programs as $program)
                <div class="panel">
                    <div class="panel-head">
                        <div>
                            <div class="panel-title">{{ $program->name }}</div>
                            <div class="panel-meta">{{ $program->major?->name }} · {{ $program->grade_year }} 级 · {{ $program->version }}</div>
                        </div>
                        <span class="chip ok">毕业 {{ rtrim(rtrim(number_format($program->total_credits, 1), '0'), '.') }} 学分</span>
                    </div>
                    <div class="qa-grid" style="margin-top:8px">
                        @foreach($program->rules as $rule)
                            <div>{{ $rule->category }} <b>{{ rtrim(rtrim(number_format($rule->min_credits, 1), '0'), '.') }}</b></div>
                        @endforeach
                    </div>
                    <form class="form" method="POST" action="{{ route('admin.org.programs.update', $program) }}" style="margin-top:10px">
                        @csrf @method('PUT')
                        <div class="field-grid">
                            <div class="field"><label>总学分</label>
                                <input class="input" name="total_credits" value="{{ $program->total_credits }}">
                            </div>
                            @foreach($categories as $category)
                                <div class="field"><label>{{ $category }}最低学分</label>
                                    <input class="input" name="rules[{{ $category }}]"
                                           value="{{ $program->ruleMap()[$category] ?? 0 }}">
                                </div>
                            @endforeach
                            <button class="btn btn-sm">更新方案</button>
                        </div>
                    </form>
                </div>
            @endforeach

            <div class="card-title" style="margin-top:16px">新建培养方案</div>
            <form method="POST" action="{{ route('admin.org.programs.store') }}">
                @csrf
                <div class="field-grid">
                    <div class="field"><label>专业</label>
                        <select class="input" name="major_id">
                            @foreach($majors as $major)<option value="{{ $major->id }}">{{ $major->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="field"><label>年级</label><input class="input" name="grade_year" value="{{ now()->year }}" required></div>
                    <div class="field"><label>方案名称</label><input class="input" name="name" value="{{ now()->year }} 级培养方案" required></div>
                    <div class="field"><label>毕业总学分</label><input class="input" name="total_credits" value="160" required></div>
                </div>
                <div class="field-grid" style="margin-top:10px">
                    @foreach($categories as $category)
                        <div class="field"><label>{{ $category }}最低学分</label>
                            <input class="input" name="rules[{{ $category }}]" value="0">
                        </div>
                    @endforeach
                    <button class="btn btn-sm btn-primary">创建方案</button>
                </div>
            </form>
        </div>
    </div>
@endsection
