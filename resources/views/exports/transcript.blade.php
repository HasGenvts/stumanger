<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <title>{{ $student->name }} · 成绩单</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: "Noto Sans CJK SC", "Noto Sans SC", -apple-system, sans-serif; color: #111; margin: 0; }
        .sheet { padding: 32px 36px 40px; }
        .head { display: flex; justify-content: space-between; align-items: flex-end; border-bottom: 2px solid #111; padding-bottom: 12px; }
        .head h1 { margin: 0; font-size: 22px; letter-spacing: 2px; }
        .head .org { font-size: 12px; color: #555; margin-top: 6px; }
        .meta { display: flex; gap: 26px; font-size: 12.5px; color: #333; margin: 16px 0 18px; flex-wrap: wrap; }
        .meta b { font-weight: 600; }
        table { width: 100%; border-collapse: collapse; font-size: 12px; }
        th, td { border: 1px solid #c9c9c9; padding: 6px 8px; }
        th { background: #f2f2f2; font-weight: 600; text-align: left; }
        td.num { text-align: right; font-variant-numeric: tabular-nums; }
        .summary { margin-top: 16px; font-size: 12.5px; display: flex; gap: 28px; }
        .foot { margin-top: 40px; font-size: 11px; color: #777; display: flex; justify-content: space-between; }
        .grade-fail { color: #b00020; }
        .sem { background: #fafafa; font-weight: 600; }
    </style>
</head>
<body>
<div class="sheet">
    <div class="head">
        <div>
            <h1>学生成绩单</h1>
            <div class="org">Score Manager · 教务系统导出</div>
        </div>
        <div style="text-align:right;font-size:12px;color:#555;">
            打印日期：{{ $generatedAt->format('Y-m-d') }}
        </div>
    </div>

    <div class="meta">
        <div>姓名：<b>{{ $student->name }}</b></div>
        <div>学号：<b>{{ $student->student_no ?: '—' }}</b></div>
        <div>班级：<b>{{ $student->class_name ?: '—' }}</b></div>
        <div>账号：{{ $student->username }}</div>
    </div>

    <table>
        <thead>
        <tr>
            <th>学期</th><th>课程</th><th>学分</th><th>平时</th><th>期中</th><th>实验</th><th>期末</th><th>总评</th><th>绩点</th><th>等级</th>
        </tr>
        </thead>
        <tbody>
        @forelse($enrollments as $item)
            <tr>
                <td>{{ $item->offering?->semester?->name }}</td>
                <td>{{ $item->course?->name }}</td>
                <td class="num">{{ $item->course?->credit }}</td>
                <td class="num">{{ $item->usual_score ?? '—' }}</td>
                <td class="num">{{ $item->midterm_score ?? '—' }}</td>
                <td class="num">{{ $item->lab_score ?? '—' }}</td>
                <td class="num">{{ $item->final_score ?? '—' }}</td>
                <td class="num">{{ $item->total_score ?? '—' }}</td>
                <td class="num">{{ \App\Support\GradePoint::point($item->total_score) ?? '—' }}</td>
                <td class="{{ \App\Support\GradePoint::passed($item->total_score) ? '' : 'grade-fail' }}">
                    {{ \App\Support\GradePoint::label($item->total_score) }}
                </td>
            </tr>
        @empty
            <tr><td colspan="10" style="text-align:center;color:#777;">暂无已发布成绩</td></tr>
        @endforelse
        </tbody>
    </table>

    @php($rows = $enrollments->map(fn ($e) => ['credit' => $e->course?->credit, 'score' => $e->total_score]))
    <div class="summary">
        <div>已修学分：<b>{{ round($enrollments->sum(fn ($e) => (float) ($e->course?->credit ?? 0)), 1) }}</b></div>
        <div>平均总评：<b>{{ $enrollments->whereNotNull('total_score')->avg('total_score') ? round($enrollments->whereNotNull('total_score')->avg('total_score'), 1) : '—' }}</b></div>
        <div>平均绩点：<b>{{ \App\Support\GradePoint::gpa($rows) ?? '—' }}</b></div>
    </div>

    <div class="foot">
        <span>本成绩单由系统自动生成，仅统计教务已发布的成绩。</span>
        <span>Score Manager</span>
    </div>
</div>
</body>
</html>
