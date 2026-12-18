<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
    public const EVENTS = [
        'grade.published' => '成绩发布',
        'enrollment.promoted' => '候补递补成功',
        'change.approved' => '调课通知',
        'appeal.decided' => '成绩复核结果',
        'warning.created' => '学业预警',
        'manual' => '教务通知',
    ];

    protected $fillable = ['user_id', 'event', 'channel', 'title', 'body', 'read_at', 'sent_at'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime', 'sent_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function eventLabel(): string
    {
        return self::EVENTS[$this->event] ?? $this->event;
    }
}
