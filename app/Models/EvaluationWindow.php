<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvaluationWindow extends Model
{
    protected $fillable = ['semester_id', 'starts_at', 'ends_at', 'require_before_scores', 'is_open'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'require_before_scores' => 'boolean',
            'is_open' => 'boolean',
        ];
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function isOpenNow(): bool
    {
        return $this->is_open && now()->between($this->starts_at, $this->ends_at);
    }

    public static function current(?Semester $semester): ?self
    {
        return $semester ? static::where('semester_id', $semester->id)->latest('id')->first() : null;
    }
}
