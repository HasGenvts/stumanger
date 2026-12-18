<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 学籍异动申请：休学 / 复学 / 退学 / 转专业 / 保留学籍。
 */
class StudentStatusLog extends Model
{
    public const TYPES = [
        'suspend' => '休学',
        'resume' => '复学',
        'withdraw' => '退学',
        'transfer' => '转专业',
        'retain' => '保留学籍',
    ];

    /** 审批通过后用户应处于的学籍状态 */
    public const TARGET_STATUS = [
        'suspend' => 'suspended',
        'resume' => 'active',
        'withdraw' => 'withdrawn',
        'transfer' => 'active',
        'retain' => 'suspended',
    ];

    protected $fillable = [
        'user_id', 'type', 'effective_semester_id', 'reason', 'status',
        'requested_by', 'approved_by', 'decided_at',
    ];

    protected function casts(): array
    {
        return ['decided_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class, 'effective_semester_id');
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }
}
