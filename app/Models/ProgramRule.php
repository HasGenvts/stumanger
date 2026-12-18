<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgramRule extends Model
{
    protected $fillable = ['program_id', 'category', 'min_credits'];

    protected function casts(): array
    {
        return ['min_credits' => 'float'];
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }
}
