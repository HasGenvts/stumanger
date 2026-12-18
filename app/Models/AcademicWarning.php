<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AcademicWarning extends Model
{
    public const TYPES = [
        'failed_credits' => '挂科学分过多',
        'gpa_low' => 'GPA 偏低',
        'credit_gap' => '毕业学分缺口',
    ];

    protected $fillable = ['user_id', 'semester_id', 'type', 'level', 'message', 'resolved_at'];

    protected function casts(): array
    {
        return ['resolved_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }
}
