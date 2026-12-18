<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** 缓考 / 免修申请 */
class ScoreRequest extends Model
{
    public const TYPES = ['deferred' => '缓考', 'exempt' => '免修'];

    /** 审批通过后写入成绩备注 */
    public const NOTE_MAP = ['deferred' => 'deferred', 'exempt' => 'exempt'];

    protected $fillable = ['enrollment_id', 'type', 'reason', 'status', 'decided_by', 'decided_at'];

    protected function casts(): array
    {
        return ['decided_at' => 'datetime'];
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }
}
