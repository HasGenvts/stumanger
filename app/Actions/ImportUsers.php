<?php

namespace App\Actions;

use App\Models\Role;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\Hash;

/**
 * 批量建号：一行一个账号，逗号或制表符分隔。
 * 格式：账号,姓名,角色,学号,班级    （角色可写 admin/teacher/student 或 学生/教师）
 */
class ImportUsers
{
    public const DEFAULT_PASSWORD = 'Stu@2026';

    /** @return array{created:int, skipped:array<int,string>} */
    public function handle(string $text, User $admin): array
    {
        $created = 0;
        $skipped = [];
        $roleIds = Role::pluck('id', 'slug');

        foreach (preg_split('/\r\n|\r|\n/', trim($text)) as $index => $line) {
            $line = trim($line);

            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            $cols = array_map('trim', preg_split('/[,\t]/', $line));
            $cols = array_pad($cols, 5, '');

            [$username, $name, $roleText, $studentNo, $className] = $cols;
            $lineNo = $index + 1;

            if ($username === '' || $name === '') {
                $skipped[] = "第 {$lineNo} 行：账号和姓名不能为空";
                continue;
            }

            if (User::withTrashed()->where('username', $username)->exists()) {
                $skipped[] = "第 {$lineNo} 行：账号 {$username} 已存在";
                continue;
            }

            $slug = $this->roleSlug($roleText);

            if (! $slug || ! isset($roleIds[$slug])) {
                $skipped[] = "第 {$lineNo} 行：角色「{$roleText}」无法识别";
                continue;
            }

            if ($slug === Role::STUDENT && $studentNo === '') {
                $skipped[] = "第 {$lineNo} 行：学生必须填学号";
                continue;
            }

            if ($studentNo !== '' && User::withTrashed()->where('student_no', $studentNo)->exists()) {
                $skipped[] = "第 {$lineNo} 行：学号 {$studentNo} 已存在";
                continue;
            }

            User::create([
                'username' => $username,
                'name' => $name,
                'role_id' => $roleIds[$slug],
                'student_no' => $slug === Role::STUDENT ? $studentNo : null,
                'class_name' => $className ?: null,
                'password' => Hash::make(self::DEFAULT_PASSWORD),
                'must_change_password' => true,
                'is_active' => true,
            ]);

            $created++;
        }

        Audit::record('user.imported', null, "批量导入账号 {$created} 个，跳过 " . count($skipped) . ' 行', [
            'created' => $created,
            'skipped' => count($skipped),
        ], $admin);

        return ['created' => $created, 'skipped' => $skipped];
    }

    private function roleSlug(string $text): ?string
    {
        return match (mb_strtolower($text)) {
            'admin', '管理员', '教务', '教务管理员' => Role::ADMIN,
            'teacher', '教师', '老师' => Role::TEACHER,
            'student', '学生' => Role::STUDENT,
            '' => Role::STUDENT,
            default => null,
        };
    }
}
