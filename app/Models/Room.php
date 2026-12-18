<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    protected $fillable = ['name', 'building', 'capacity'];

    public function label(): string
    {
        return trim(($this->building ? $this->building . ' ' : '') . $this->name);
    }

    public function exams(): HasMany
    {
        return $this->hasMany(ExamSchedule::class);
    }
}
