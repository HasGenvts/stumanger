<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Course extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'teacher_id', 'description'];

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function weights(): HasOne
    {
        return $this->hasOne(ScoreWeight::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function students()
    {
        return $this->belongsToMany(User::class, 'enrollments', 'course_id', 'student_id')
            ->withPivot(['usual_score', 'midterm_score', 'lab_score', 'final_score', 'total_score'])
            ->withTimestamps();
    }

    /** 该课程的权重配置，缺失时按 20/20/20/40 处理 */
    public function weightConfig(): ScoreWeight
    {
        return $this->weights ?? new ScoreWeight([
            'usual' => 0.2, 'midterm' => 0.2, 'lab' => 0.2, 'final' => 0.4,
        ]);
    }
}
