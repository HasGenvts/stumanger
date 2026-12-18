<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Evaluation extends Model
{
    public const QUESTIONS = [
        'clarity' => '讲授清晰',
        'engagement' => '课堂互动',
        'fairness' => '评分公平',
        'workload' => '作业量合理',
    ];

    protected $fillable = ['offering_id', 'student_id', 'scores_json', 'comment', 'submitted_at'];

    protected function casts(): array
    {
        return ['scores_json' => 'array', 'submitted_at' => 'datetime'];
    }

    public function offering(): BelongsTo
    {
        return $this->belongsTo(CourseOffering::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function average(): ?float
    {
        $values = array_filter((array) $this->scores_json, fn ($v) => is_numeric($v));

        return $values === [] ? null : round(array_sum($values) / count($values), 1);
    }
}
