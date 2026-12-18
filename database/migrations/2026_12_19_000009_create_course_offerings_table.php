<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 开课实例：同一门课每学期开一次，教师、容量、时间、选课窗口都挂在这里
        Schema::create('course_offerings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('semester_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedSmallInteger('capacity')->nullable();
            $table->string('schedule', 64)->nullable();      // 周二 3-4 节 · 教学楼 A305
            $table->dateTime('enroll_start')->nullable();
            $table->dateTime('enroll_end')->nullable();
            $table->dateTime('withdraw_end')->nullable();
            $table->string('status', 16)->default('published'); // draft/published/closed/grading/graded/archived
            $table->timestamps();

            $table->unique(['course_id', 'semester_id']);
            $table->index(['semester_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_offerings');
    }
};
