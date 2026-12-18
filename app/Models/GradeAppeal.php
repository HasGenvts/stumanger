<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GradeAppeal extends Model
{
    public const STATUSES = [
        'pending' => '待教师复核',
        'teacher' => '教师已回复',
        'approved' => '已改分',
        'rejected' => '维持原成绩',
    ];

    protected $fillable = [
        'enrollment_id', 'student_id', 'reason', 'status',
        'teacher_note', 'admin_note', 'decided_by', 'decided_at',
    ];

    protected function casts(): array
    {
        return ['decided_at' => 'datetime'];
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
