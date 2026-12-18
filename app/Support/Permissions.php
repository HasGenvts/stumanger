<?php

namespace App\Support;

/**
 * 权限点清单。角色与权限的绑定存在 role_permissions 表，可在后台调整。
 */
class Permissions
{
    public const ALL = [
        'courses.manage' => '课程与开课管理',
        'semesters.manage' => '学期与归档',
        'users.manage' => '账号管理',
        'announcements.manage' => '公告管理',
        'grades.view' => '查看成绩',
        'grades.enter' => '录入成绩',
        'grades.publish' => '发布成绩',
        'audit.view' => '查看审计日志',
        'stats.view' => '查看统计报表',
        'trash.manage' => '回收站',
        'roles.manage' => '角色权限',
        'export.all' => '导出全校数据',
        'export.own' => '导出本课程数据',
        'org.manage' => '组织与培养方案',
        'rounds.manage' => '选课轮次与抽签',
        'rooms.manage' => '教室与排课',
        'exams.manage' => '考试安排',
        'approvals.manage' => '审批中心',
        'evaluations.view' => '评教结果',
        'warnings.manage' => '学业预警',
        'api.manage' => 'API Token',
        'messages.send' => '发送消息',
    ];

    public static function label(string $permission): string
    {
        return self::ALL[$permission] ?? $permission;
    }

    /** 内置角色默认权限：库里没有配置时使用 */
    public static function defaults(): array
    {
        return [
            'admin' => array_keys(self::ALL),
            'teacher' => ['grades.view', 'grades.enter', 'stats.view', 'export.own', 'exams.manage'],
            'student' => ['grades.view'],
        ];
    }
}
