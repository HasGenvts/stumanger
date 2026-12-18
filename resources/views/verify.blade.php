<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>成绩单验真 · 学生成绩管理系统</title>
    <link rel="stylesheet" href="{{ asset('css/glass.css') }}">
</head>
<body>
<main class="page" style="max-width:820px;margin:40px auto">
    <section class="glass hero">
        <h1>成绩单验真</h1>
        <p class="sub">输入成绩单右下角的验真码（或直接扫描二维码），核验这份成绩单是否由教务系统签发</p>
        <form class="toolbar" method="GET" action="{{ route('verify.show') }}" style="margin-top:12px">
            <input class="input" name="code" value="{{ $code }}" placeholder="验真码，如 DEMO-XXXX-XXXX" style="flex:1">
            <button class="btn btn-primary">核验</button>
        </form>
    </section>

    @if($code)
        @if($record && $student)
            <div class="glass card" style="margin-top:14px">
                <div class="toolbar" style="justify-content:space-between">
                    <span class="chip ok">验真通过</span>
                    <span class="muted">核验次数 {{ $record->hits }}</span>
                </div>
                <h2 class="card-title">{{ $student->name }}</h2>
                <div class="grid grid-2" style="margin-top:10px">
                    <div><div class="muted">学号</div><div>{{ $student->student_no }}</div></div>
                    <div><div class="muted">专业</div><div>{{ $student->major?->name ?: '—' }}</div></div>
                    <div><div class="muted">院系</div><div>{{ $student->department?->name ?: '—' }}</div></div>
                    <div><div class="muted">学籍状态</div><div>{{ $student->enrollmentStatusLabel() }}</div></div>
                </div>

                @if($progress)
                    <div class="grid grid-3" style="margin-top:14px">
                        <div class="stat"><div class="num">{{ $progress['gpa'] ?? '—' }}</div><div class="muted">GPA</div></div>
                        <div class="stat"><div class="num">{{ $progress['total_earned'] }}</div><div class="muted">已获学分</div></div>
                        <div class="stat"><div class="num">{{ $progress['total_required'] }}</div><div class="muted">毕业要求</div></div>
                    </div>
                    <h3 class="card-title" style="margin-top:16px">分类学分进度</h3>
                    @foreach($progress['categories'] as $row)
                        <div style="margin-bottom:8px">
                            <div class="toolbar" style="justify-content:space-between">
                                <span>{{ $row['category'] }}</span>
                                <span class="muted">{{ $row['earned'] }} / {{ $row['required'] }}</span>
                            </div>
                            <div class="progress"><div class="bar" style="width: {{ $row['required'] > 0 ? min(100, round($row['earned'] / $row['required'] * 100)) : 0 }}%"></div></div>
                        </div>
                    @endforeach
                @endif

                <div class="muted" style="margin-top:14px">
                    签发时间 {{ $record->issued_at?->format('Y-m-d') }} ·
                    有效期至 {{ $record->expires_at?->format('Y-m-d') ?: '长期' }}
                </div>
            </div>
        @else
            <div class="glass card" style="margin-top:14px">
                <div class="chip danger">验真失败</div>
                <p class="muted">找不到验真码「{{ $code }}」，或该码已过期。请确认成绩单真伪，必要时联系学校教务部门。</p>
            </div>
        @endif
    @endif

    <p class="muted" style="text-align:center;margin-top:20px">
        <a href="{{ url('/') }}">返回系统首页</a>
    </p>
</main>
</body>
</html>
