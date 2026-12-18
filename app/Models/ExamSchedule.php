<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamSchedule extends Model
{
    protected $fillable = ['offering_id', 'exam_date', 'starts_at', 'ends_at', 'room_id', 'invigilator_id', 'note'];

    protected function casts(): array
    {
        return ['exam_date' => 'date'];
    }

    public function offering(): BelongsTo
    {
        return $this->belongsTo(CourseOffering::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function invigilator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invigilator_id');
    }
}
