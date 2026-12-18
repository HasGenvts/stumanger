<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Waitlist extends Model
{
    public const STATUS_WAITING = 'waiting';
    public const STATUS_PROMOTED = 'promoted';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = ['offering_id', 'student_id', 'status', 'promoted_at'];

    protected function casts(): array
    {
        return ['promoted_at' => 'datetime'];
    }

    public function offering(): BelongsTo
    {
        return $this->belongsTo(CourseOffering::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }
}
