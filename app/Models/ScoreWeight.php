<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScoreWeight extends Model
{
    protected $fillable = ['course_id', 'offering_id', 'usual', 'midterm', 'lab', 'final'];

    protected function casts(): array
    {
        return [
            'usual' => 'float',
            'midterm' => 'float',
            'lab' => 'float',
            'final' => 'float',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function offering(): BelongsTo
    {
        return $this->belongsTo(CourseOffering::class);
    }

    /**
     * 按权重计算总评，任一成绩缺失返回 null。
     */
    public function total(?float $usual, ?float $midterm, ?float $lab, ?float $final): ?float
    {
        if ($usual === null || $midterm === null || $lab === null || $final === null) {
            return null;
        }

        $total = $usual * $this->usual
            + $midterm * $this->midterm
            + $lab * $this->lab
            + $final * $this->final;

        return round($total, 2);
    }

    /** 权重之和是否为 1（允许两位小数误差） */
    public function isBalanced(): bool
    {
        return abs(($this->usual + $this->midterm + $this->lab + $this->final) - 1.0) < 0.001;
    }

    protected static function booted(): void
    {
        static::creating(function (self $weight) {
            if (! $weight->offering_id && $weight->course_id) {
                $weight->offering_id = Course::find($weight->course_id)?->currentOffering()->id;
            }

            if ($weight->offering_id && ! $weight->course_id) {
                $weight->course_id = CourseOffering::find($weight->offering_id)?->course_id;
            }
        });
    }
}
