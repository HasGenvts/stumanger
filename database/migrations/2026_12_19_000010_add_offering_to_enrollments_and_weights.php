<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 课程主数据：加课程代码与学分
        Schema::table('courses', function (Blueprint $table) {
            $table->string('code', 32)->nullable()->after('id');
            $table->decimal('credit', 3, 1)->default(3.0)->after('name');
        });

        // 选课：挂到开课实例，并支持软退选
        Schema::table('enrollments', function (Blueprint $table) {
            $table->unsignedBigInteger('offering_id')->nullable()->after('id')->index();
            $table->string('status', 16)->default('enrolled')->after('student_id');
            $table->dateTime('withdrawn_at')->nullable()->after('status');
        });

        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropUnique(['course_id', 'student_id']);
        });

        Schema::table('enrollments', function (Blueprint $table) {
            // 同一学期同一门课只能留一条（退选后复用同一条记录）
            $table->unique(['offering_id', 'student_id']);
        });

        // 权重：挂到开课实例，每次开课独立配置
        Schema::table('score_weights', function (Blueprint $table) {
            $table->unsignedBigInteger('offering_id')->nullable()->after('id')->index();
        });

        Schema::table('score_weights', function (Blueprint $table) {
            $table->unique(['offering_id']);
        });

        // 学号唯一（允许为空）
        Schema::table('users', function (Blueprint $table) {
            $table->unique(['student_no']);
        });

        $this->backfill();
    }

    /** 把历史数据挂到默认学期的一份开课实例上 */
    private function backfill(): void
    {
        $semesterId = DB::table('semesters')->where('is_current', true)->value('id');

        if (! $semesterId) {
            $semesterId = DB::table('semesters')->insertGetId([
                'name' => '2026-2027 秋季学期',
                'starts_on' => '2026-09-01',
                'ends_on' => '2027-01-15',
                'is_current' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 历史成绩已经录入且可见，直接标记为已发布
        foreach (DB::table('courses')->orderBy('id')->get() as $course) {
            $offeringId = DB::table('course_offerings')->insertGetId([
                'course_id' => $course->id,
                'semester_id' => $semesterId,
                'teacher_id' => $course->teacher_id,
                'status' => 'published',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('enrollments')->where('course_id', $course->id)
                ->update(['offering_id' => $offeringId]);

            DB::table('score_weights')->where('course_id', $course->id)
                ->update(['offering_id' => $offeringId]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['student_no']);
        });

        Schema::table('score_weights', function (Blueprint $table) {
            $table->dropUnique(['offering_id']);
            $table->dropColumn('offering_id');
        });

        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropUnique(['offering_id', 'student_id']);
            $table->unique(['course_id', 'student_id']);
            $table->dropColumn(['offering_id', 'status', 'withdrawn_at']);
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn(['code', 'credit']);
        });
    }
};
