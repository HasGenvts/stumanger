<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MessageSubscription extends Model
{
    protected $fillable = ['user_id', 'event', 'channels_json'];

    protected function casts(): array
    {
        return ['channels_json' => 'array'];
    }

    public static function channelsFor(int $userId, string $event): array
    {
        $row = static::where('user_id', $userId)->where('event', $event)->first();

        return $row?->channels_json ?: ['inapp'];
    }
}
