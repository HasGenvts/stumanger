<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Enrollment extends Model
{
    use HasFactory;

    protected $fillable = [
        'course_id', 'student_id',
        'usual_score', 'midterm_score', 'lab_score', 'final_score', 'total_score',
    ];

    protected function casts(): array
    {
        return [
            'usual_score' => 'float',
            'midterm_score' => 'float',
            'lab_score' => 'float',
            'final_score' => 'float',
            'total_score' => 'float',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    /** 按课程权重重算总评并保存 */
    public function recalculate(): void
    {
        $this->total_score = $this->course->weightConfig()->total(
            $this->usual_score, $this->midterm_score, $this->lab_score, $this->final_score
        );
        $this->save();
    }
}
