<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChangeRequest extends Model
{
    public const STATUSES = ['pending' => '待审批', 'approved' => '已通过', 'rejected' => '已驳回'];

    protected $fillable = [
        'offering_id', 'type', 'from_schedule', 'to_schedule', 'reason', 'status',
        'requested_by', 'approved_by', 'decided_at',
    ];

    protected function casts(): array
    {
        return ['decided_at' => 'datetime'];
    }

    public function offering(): BelongsTo
    {
        return $this->belongsTo(CourseOffering::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function typeLabel(): string
    {
        return $this->type === 'cancel' ? '停课' : '调课';
    }
}
