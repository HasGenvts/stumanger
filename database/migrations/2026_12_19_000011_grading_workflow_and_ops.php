<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 二期 / 三期骨架：
 * - 成绩两步发布（录入 → 提交 → 教务发布）
 * - 重修 / 补考 / 缺考缓考免修
 * - 教务代退、成绩修改留痕
 * - 账号状态与首登改密、软删除（回收站）
 * - 学期归档、公告、审计日志、角色权限
 */
return new class extends Migration
{
    public function up(): void
    {
        // ---------- 选课 / 成绩 ----------
        Schema::table('enrollments', function (Blueprint $table) {
            $table->string('score_status', 16)->default('draft')->after('status'); // draft/submitted/published
            $table->dateTime('published_at')->nullable()->after('score_status');
            $table->unsignedBigInteger('published_by')->nullable()->after('published_at');
            $table->unsignedSmallInteger('attempt')->default(1)->after('published_by');      // 第几次修读
            $table->string('attempt_type', 16)->default('normal')->after('attempt');         // normal/retake/makeup
            $table->string('score_note', 16)->nullable()->after('attempt_type');             // absent/deferred/exempt
            $table->string('withdraw_reason', 200)->nullable()->after('withdrawn_at');
            $table->unsignedBigInteger('withdrawn_by')->nullable()->after('withdraw_reason');
        });

        Schema::table('enrollments', function (Blueprint $table) {
            $table->index(['offering_id', 'score_status']);
        });

        // 历史成绩本来就对学生可见，直接标为已发布
        DB::table('enrollments')->whereNotNull('total_score')->update([
            'score_status' => 'published',
            'published_at' => now(),
        ]);

        // ---------- 开课实例 ----------
        Schema::table('course_offerings', function (Blueprint $table) {
            $table->dateTime('grades_submitted_at')->nullable()->after('status');
            $table->dateTime('grades_published_at')->nullable()->after('grades_submitted_at');
        });

        // ---------- 学期 ----------
        Schema::table('semesters', function (Blueprint $table) {
            $table->string('status', 16)->default('open')->after('is_current'); // open/archived
            $table->dateTime('archived_at')->nullable()->after('status');
        });

        // ---------- 课程 / 用户：软删除 + 账号状态 ----------
        Schema::table('courses', function (Blueprint $table) {
            $table->softDeletes();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->softDeletes();
            $table->boolean('is_active')->default(true)->after('class_name');
            $table->boolean('must_change_password')->default(false)->after('is_active');
            $table->dateTime('last_login_at')->nullable()->after('must_change_password');
            $table->unsignedTinyInteger('failed_attempts')->default(0)->after('last_login_at');
            $table->dateTime('locked_until')->nullable()->after('failed_attempts');
        });

        // ---------- 成绩修改留痕 ----------
        Schema::create('score_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('field', 32);              // usual_score / total_score / score_status ...
            $table->string('old_value', 64)->nullable();
            $table->string('new_value', 64)->nullable();
            $table->string('reason', 200)->nullable();
            $table->timestamps();
            $table->index(['enrollment_id', 'created_at']);
        });

        // ---------- 审计日志 ----------
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('action', 64);             // course.created / score.published / login.failed ...
            $table->string('target_type', 64)->nullable();
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('description', 300)->nullable();
            $table->string('ip', 45)->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->index(['action', 'created_at']);
            $table->index(['user_id', 'created_at']);
        });

        // ---------- 公告 ----------
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->string('title', 120);
            $table->text('body');
            $table->string('audience', 16)->default('all'); // all/student/teacher
            $table->boolean('is_pinned')->default(false);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->dateTime('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('announcement_reads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('announcement_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('user_id');
            $table->dateTime('read_at')->nullable();
            $table->unique(['announcement_id', 'user_id']);
        });

        // ---------- 角色权限 ----------
        Schema::create('role_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->string('permission', 64);
            $table->unique(['role_id', 'permission']);
        });

        $this->seedPermissions();
    }

    /** 给三个内置角色写入默认权限，之后可在后台调整 */
    private function seedPermissions(): void
    {
        $defaults = [
            'admin' => [
                'courses.manage', 'semesters.manage', 'users.manage', 'announcements.manage',
                'grades.view', 'grades.publish', 'grades.enter', 'audit.view', 'stats.view',
                'trash.manage', 'roles.manage', 'export.all',
            ],
            'teacher' => ['grades.view', 'grades.enter', 'stats.view', 'export.own'],
            'student' => ['grades.view'],
        ];

        foreach ($defaults as $slug => $permissions) {
            $roleId = DB::table('roles')->where('slug', $slug)->value('id');

            if (! $roleId) {
                continue;
            }

            foreach ($permissions as $permission) {
                DB::table('role_permissions')->insertOrIgnore([
                    'role_id' => $roleId,
                    'permission' => $permission,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('role_permissions');
        Schema::dropIfExists('announcement_reads');
        Schema::dropIfExists('announcements');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('score_logs');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['deleted_at', 'is_active', 'must_change_password', 'last_login_at', 'failed_attempts', 'locked_until']);
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });

        Schema::table('semesters', function (Blueprint $table) {
            $table->dropColumn(['status', 'archived_at']);
        });

        Schema::table('course_offerings', function (Blueprint $table) {
            $table->dropColumn(['grades_submitted_at', 'grades_published_at']);
        });

        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropIndex(['offering_id', 'score_status']);
            $table->dropColumn([
                'score_status', 'published_at', 'published_by', 'attempt', 'attempt_type',
                'score_note', 'withdraw_reason', 'withdrawn_by',
            ]);
        });
    }
};
