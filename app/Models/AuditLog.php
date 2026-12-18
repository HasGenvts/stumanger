<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    protected $fillable = ['user_id', 'action', 'target_type', 'target_id', 'description', 'ip', 'meta', 'prev_hash', 'hash'];

    protected function casts(): array
    {
        return ['meta' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** 动作给人看的名字 */
    public function actionLabel(): string
    {
        $map = [
            'login.succeeded' => '登录成功',
            'login.failed' => '登录失败',
            'login.locked' => '账号锁定',
            'logout' => '退出登录',
            'password.changed' => '修改密码',
            'course.created' => '新建课程',
            'course.updated' => '修改课程',
            'course.deleted' => '删除课程',
            'course.restored' => '恢复课程',
            'offering.updated' => '调整开课',
            'offering.copied' => '复制开课',
            'enrollment.enrolled' => '学生选课',
            'enrollment.withdrawn' => '退选',
            'enrollment.force_withdrawn' => '教务代退',
            'enrollment.restored' => '恢复选课',
            'score.updated' => '修改成绩',
            'grade.submitted' => '提交成绩',
            'grade.published' => '发布成绩',
            'grade.unpublished' => '撤回成绩',
            'semester.created' => '新建学期',
            'semester.archived' => '归档学期',
            'semester.current' => '切换当前学期',
            'user.created' => '新建账号',
            'user.imported' => '批量导入账号',
            'user.updated' => '修改账号',
            'user.deleted' => '删除账号',
            'user.restored' => '恢复账号',
            'announcement.created' => '发布公告',
            'announcement.deleted' => '删除公告',
            'roles.updated' => '调整角色权限',
            'export.scores' => '导出成绩',
            'export.roster' => '导出名单',
            'export.transcript' => '导出成绩单',
        ];

        return $map[$this->action] ?? $this->action;
    }

    public function icon(): string
    {
        return str_starts_with($this->action, 'login.failed') || str_starts_with($this->action, 'login.locked')
            ? '⚠'
            : (str_contains($this->action, 'deleted') ? '🗑' : '•');
    }
}
