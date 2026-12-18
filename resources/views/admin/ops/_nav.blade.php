@php($tabs = [
    ['route' => 'admin.ops.index', 'label' => '运营总览', 'match' => 'admin.ops.*'],
    ['route' => 'admin.org.index', 'label' => '组织与培养方案', 'match' => 'admin.org.*'],
    ['route' => 'admin.status.index', 'label' => '学籍异动', 'match' => 'admin.status.*'],
    ['route' => 'admin.rounds.index', 'label' => '选课轮次/候补', 'match' => 'admin.rounds.*'],
    ['route' => 'admin.approvals.index', 'label' => '开课审批', 'match' => 'admin.approvals.*'],
    ['route' => 'admin.changes.index', 'label' => '调课审批', 'match' => 'admin.changes.*'],
    ['route' => 'admin.rooms.index', 'label' => '教室与冲突', 'match' => 'admin.rooms.*'],
    ['route' => 'admin.exams.index', 'label' => '考试安排', 'match' => 'admin.exams.*'],
    ['route' => 'admin.appeals.index', 'label' => '复核/缓考免修', 'match' => 'admin.appeals.*'],
    ['route' => 'admin.gpa.index', 'label' => '绩点规则', 'match' => 'admin.gpa.*'],
    ['route' => 'admin.evaluations.index', 'label' => '评教', 'match' => 'admin.evaluations.*'],
    ['route' => 'admin.warnings.index', 'label' => '学业预警', 'match' => 'admin.warnings.*'],
    ['route' => 'admin.workload.index', 'label' => '工作量', 'match' => 'admin.workload.*'],
    ['route' => 'admin.messages.index', 'label' => '消息中心', 'match' => 'admin.messages.*'],
    ['route' => 'admin.tokens.index', 'label' => 'API Token', 'match' => 'admin.tokens.*'],
])
<div class="glass card" style="padding:12px 14px;margin-bottom:16px">
    <div class="ops-nav">
        @foreach($tabs as $tab)
            <a class="chip {{ request()->routeIs($tab['match']) ? 'ok' : '' }}" href="{{ route($tab['route']) }}">{{ $tab['label'] }}</a>
        @endforeach
    </div>
</div>
