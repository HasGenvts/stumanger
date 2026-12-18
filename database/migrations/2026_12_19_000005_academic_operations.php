<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 教学运营补全（第 5 批）：
 * 组织维度、学籍异动、培养方案与毕业审核、选课轮次与抽签、先修课、教室与排课冲突、
 * 开课审批、调课申请、考试安排、成绩复核、缓考免修、绩点规则版本、评教、
 * 学业预警、消息中心、API Token、成绩单验真、审计链。
 */
return new class extends Migration
{
    public function up(): void
    {
        // ---------- 组织维度 ----------
        Schema::create('schools', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('code', 20)->unique();
            $table->timestamps();
        });

        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('code', 20);
            $table->timestamps();
            $table->unique(['school_id', 'code']);
        });

        Schema::create('majors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('code', 20);
            $table->unsignedTinyInteger('duration_years')->default(4);
            $table->timestamps();
            $table->unique(['department_id', 'code']);
        });

        // ---------- 培养方案 ----------
        Schema::create('programs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('major_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('grade_year');
            $table->string('name', 80);
            $table->decimal('total_credits', 5, 1)->default(160);
            $table->string('version', 20)->default('v1');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['major_id', 'grade_year', 'version']);
        });

        Schema::create('program_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained()->cascadeOnDelete();
            $table->string('category', 16);              // 必修/选修/通识/实践
            $table->decimal('min_credits', 5, 1)->default(0);
            $table->timestamps();
            $table->unique(['program_id', 'category']);
        });

        Schema::create('course_prerequisites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('prerequisite_id')->constrained('courses')->cascadeOnDelete();
            $table->decimal('min_score', 5, 2)->default(60);
            $table->timestamps();
            $table->unique(['course_id', 'prerequisite_id']);
        });

        // ---------- 教室 / 排课 ----------
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->string('name', 40);
            $table->string('building', 40)->nullable();
            $table->unsignedSmallInteger('capacity')->default(60);
            $table->timestamps();
        });

        Schema::table('course_offerings', function (Blueprint $table) {
            $table->foreignId('room_id')->nullable()->after('schedule')->constrained()->nullOnDelete();
            $table->decimal('coefficient', 4, 2)->default(1)->after('room_id');  // 工作量系数
            $table->string('approval_status', 16)->default('approved')->after('status'); // draft/submitted/approved/rejected
            $table->unsignedBigInteger('approved_by')->nullable()->after('approval_status');
            $table->dateTime('approved_at')->nullable()->after('approved_by');
            $table->string('reject_reason', 200)->nullable()->after('approved_at');
        });

        // ---------- 选课轮次 / 候补 ----------
        Schema::create('enrollment_rounds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('semester_id')->constrained()->cascadeOnDelete();
            $table->string('name', 40);
            $table->string('phase', 16)->default('main');   // prelim/main/adjust
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->decimal('credit_cap', 4, 1)->default(25);
            $table->boolean('allows_lottery')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('waitlists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('offering_id')->constrained('course_offerings')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 16)->default('waiting'); // waiting/promoted/cancelled
            $table->dateTime('promoted_at')->nullable();
            $table->timestamps();
            $table->unique(['offering_id', 'student_id']);
        });

        Schema::table('enrollments', function (Blueprint $table) {
            $table->unsignedBigInteger('round_id')->nullable()->after('offering_id');
            $table->string('source', 16)->default('manual')->after('round_id'); // manual/lottery/waitlist/admin
        });

        // ---------- 学籍异动 ----------
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('school_id')->nullable()->after('role_id')->constrained()->nullOnDelete();
            $table->foreignId('department_id')->nullable()->after('school_id')->constrained()->nullOnDelete();
            $table->foreignId('major_id')->nullable()->after('department_id')->constrained()->nullOnDelete();
            $table->foreignId('program_id')->nullable()->after('major_id')->constrained('programs')->nullOnDelete();
            $table->unsignedSmallInteger('grade_year')->nullable()->after('program_id');
            $table->string('enrollment_status', 16)->default('active')->after('grade_year'); // active/suspended/withdrawn/graduated
            $table->string('transcript_code', 32)->nullable()->unique()->after('enrollment_status');
        });

        Schema::create('student_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 16);                       // suspend/resume/withdraw/transfer/retain
            $table->foreignId('effective_semester_id')->nullable()->constrained('semesters')->nullOnDelete();
            $table->string('reason', 300)->nullable();
            $table->string('status', 16)->default('pending'); // pending/approved/rejected
            $table->unsignedBigInteger('requested_by')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->dateTime('decided_at')->nullable();
            $table->timestamps();
        });

        // ---------- 调课 / 停课 ----------
        Schema::create('change_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('offering_id')->constrained('course_offerings')->cascadeOnDelete();
            $table->string('type', 16)->default('change');     // change/cancel
            $table->string('from_schedule', 64)->nullable();
            $table->string('to_schedule', 64)->nullable();
            $table->string('reason', 300);
            $table->string('status', 16)->default('pending');
            $table->unsignedBigInteger('requested_by')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->dateTime('decided_at')->nullable();
            $table->timestamps();
        });

        // ---------- 考试安排 ----------
        Schema::create('exam_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('offering_id')->constrained('course_offerings')->cascadeOnDelete();
            $table->date('exam_date');
            $table->string('starts_at', 5);
            $table->string('ends_at', 5);
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('invigilator_id')->nullable();
            $table->string('note', 120)->nullable();
            $table->timestamps();
            $table->unique(['offering_id', 'exam_date', 'starts_at']);
        });

        // ---------- 成绩复核 / 缓考免修 ----------
        Schema::create('grade_appeals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->string('reason', 400);
            $table->string('status', 16)->default('pending'); // pending/teacher/admin/approved/rejected
            $table->string('teacher_note', 300)->nullable();
            $table->string('admin_note', 300)->nullable();
            $table->unsignedBigInteger('decided_by')->nullable();
            $table->dateTime('decided_at')->nullable();
            $table->timestamps();
        });

        Schema::create('score_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_id')->constrained()->cascadeOnDelete();
            $table->string('type', 16);                        // deferred(缓考)/exempt(免修)
            $table->string('reason', 400);
            $table->string('status', 16)->default('pending');
            $table->unsignedBigInteger('decided_by')->nullable();
            $table->dateTime('decided_at')->nullable();
            $table->timestamps();
        });

        // ---------- 绩点规则版本 ----------
        Schema::create('gpa_rules', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('grade_year')->nullable(); // 空 = 默认
            $table->string('scale', 8)->default('4.0');
            $table->json('table_json');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // ---------- 评教 ----------
        Schema::create('evaluation_windows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('semester_id')->constrained()->cascadeOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->boolean('require_before_scores')->default(false);
            $table->boolean('is_open')->default(true);
            $table->timestamps();
        });

        Schema::create('evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('offering_id')->constrained('course_offerings')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->json('scores_json');
            $table->string('comment', 500)->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->timestamps();
            $table->unique(['offering_id', 'student_id']);
        });

        // ---------- 学业预警 ----------
        Schema::create('academic_warnings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('semester_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 24);          // failed_credits/gpa_low/credit_gap
            $table->string('level', 16)->default('normal'); // normal/serious
            $table->string('message', 300);
            $table->dateTime('resolved_at')->nullable();
            $table->timestamps();
        });

        // ---------- 消息中心 ----------
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();   // 空 = 群发快照
            $table->string('event', 32)->default('manual');
            $table->string('channel', 16)->default('inapp');     // inapp/mail/sms
            $table->string('title', 120);
            $table->text('body')->nullable();
            $table->dateTime('read_at')->nullable();
            $table->dateTime('sent_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'read_at']);
        });

        Schema::create('message_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('event', 32);
            $table->json('channels_json');
            $table->timestamps();
            $table->unique(['user_id', 'event']);
        });

        // ---------- API Token ----------
        Schema::create('api_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->string('token_hash', 64)->unique();
            $table->json('abilities_json');
            $table->dateTime('last_used_at')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->timestamps();
        });

        // ---------- 成绩单验真 ----------
        Schema::create('transcript_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('code', 24)->unique();
            $table->dateTime('issued_at')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->unsignedInteger('hits')->default(0);
            $table->timestamps();
        });

        // ---------- 审计链 ----------
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->string('prev_hash', 64)->nullable()->after('meta');
            $table->string('hash', 64)->nullable()->after('prev_hash');
        });

        // ---------- 课程类别 ----------
        Schema::table('courses', function (Blueprint $table) {
            $table->string('category', 16)->default('必修')->after('credit'); // 必修/选修/通识/实践
        });

        // ---------- 默认组织数据 ----------
        if (DB::table('schools')->count() === 0) {
            $schoolId = DB::table('schools')->insertGetId([
                'name' => '示例大学', 'code' => 'DEMO', 'created_at' => now(), 'updated_at' => now(),
            ]);
            $deptId = DB::table('departments')->insertGetId([
                'school_id' => $schoolId, 'name' => '计算机学院', 'code' => 'CS',
                'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('majors')->insert([
                ['department_id' => $deptId, 'name' => '软件工程', 'code' => 'SE', 'duration_years' => 4, 'created_at' => now(), 'updated_at' => now()],
                ['department_id' => $deptId, 'name' => '计算机科学与技术', 'code' => 'CST', 'duration_years' => 4, 'created_at' => now(), 'updated_at' => now()],
            ]);
            DB::table('users')->whereNull('school_id')->update(['school_id' => $schoolId, 'department_id' => $deptId]);
        }
    }

    public function down(): void
    {
        Schema::table('courses', fn (Blueprint $t) => $t->dropColumn('category'));
        Schema::table('audit_logs', fn (Blueprint $t) => $t->dropColumn(['prev_hash', 'hash']));
        Schema::dropIfExists('transcript_verifications');
        Schema::dropIfExists('api_tokens');
        Schema::dropIfExists('message_subscriptions');
        Schema::dropIfExists('messages');
        Schema::dropIfExists('academic_warnings');
        Schema::dropIfExists('evaluations');
        Schema::dropIfExists('evaluation_windows');
        Schema::dropIfExists('gpa_rules');
        Schema::dropIfExists('score_requests');
        Schema::dropIfExists('grade_appeals');
        Schema::dropIfExists('exam_schedules');
        Schema::dropIfExists('change_requests');
        Schema::dropIfExists('student_status_logs');
        Schema::table('users', function (Blueprint $t) {
            $t->dropConstrainedForeignId('school_id');
            $t->dropConstrainedForeignId('department_id');
            $t->dropConstrainedForeignId('major_id');
            $t->dropConstrainedForeignId('program_id');
            $t->dropColumn(['grade_year', 'enrollment_status', 'transcript_code']);
        });
        Schema::dropIfExists('waitlists');
        Schema::table('enrollments', fn (Blueprint $t) => $t->dropColumn(['round_id', 'source']));
        Schema::dropIfExists('enrollment_rounds');
        Schema::table('course_offerings', function (Blueprint $t) {
            $t->dropConstrainedForeignId('room_id');
            $t->dropColumn(['coefficient', 'approval_status', 'approved_by', 'approved_at', 'reject_reason']);
        });
        Schema::dropIfExists('rooms');
        Schema::dropIfExists('course_prerequisites');
        Schema::dropIfExists('program_rules');
        Schema::dropIfExists('programs');
        Schema::dropIfExists('majors');
        Schema::dropIfExists('departments');
        Schema::dropIfExists('schools');
    }
};
