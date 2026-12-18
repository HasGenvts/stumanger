<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScoreLog extends Model
{
    protected $fillable = ['enrollment_id', 'user_id', 'field', 'old_value', 'new_value', 'reason'];

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function fieldLabel(): string
    {
        return match ($this->field) {
            'usual_score' => '平时',
            'midterm_score' => '期中',
            'lab_score' => '实验',
            'final_score' => '期末',
            'total_score' => '总评',
            'score_note' => '成绩标记',
            'attempt_type' => '修读类型',
            'score_status' => '发布状态',
            default => $this->field,
        };
    }

    public function valueLabel(?string $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        return match ($this->field) {
            'score_note' => Enrollment::scoreNotes()[$value] ?? $value,
            'attempt_type' => Enrollment::attemptTypes()[$value] ?? $value,
            'score_status' => match ($value) {
                Enrollment::SCORE_SUBMITTED => '待发布',
                Enrollment::SCORE_PUBLISHED => '已发布',
                default => '未提交',
            },
            default => $value,
        };
    }
}
