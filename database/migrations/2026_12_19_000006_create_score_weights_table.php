<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('score_weights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->unique()->constrained()->cascadeOnDelete();
            $table->decimal('usual', 4, 2)->default(0.20);   // 平时
            $table->decimal('midterm', 4, 2)->default(0.20); // 期中
            $table->decimal('lab', 4, 2)->default(0.20);     // 实验
            $table->decimal('final', 4, 2)->default(0.40);   // 期末
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('score_weights');
    }
};
