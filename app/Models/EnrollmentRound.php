<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 选课轮次：预选（志愿+抽签）/ 正选 / 补退选，各自独立时间窗与学分上限。
 */
class EnrollmentRound extends Model
{
    public const PHASES = ['prelim' => '预选', 'main' => '正选', 'adjust' => '补退选'];

    protected $fillable = ['semester_id', 'name', 'phase', 'starts_at', 'ends_at', 'credit_cap', 'allows_lottery', 'is_active'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'credit_cap' => 'float',
            'allows_lottery' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function phaseLabel(): string
    {
        return self::PHASES[$this->phase] ?? $this->phase;
    }

    public function isOpen(): bool
    {
        return $this->is_active && now()->between($this->starts_at, $this->ends_at);
    }

    /** 当前时间命中的轮次 */
    public static function openFor(?Semester $semester): ?self
    {
        if (! $semester) {
            return null;
        }

        return static::where('semester_id', $semester->id)
            ->where('is_active', true)
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>=', now())
            ->orderBy('starts_at')
            ->first();
    }
}
