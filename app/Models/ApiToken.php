<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApiToken extends Model
{
    protected $fillable = ['user_id', 'name', 'token_hash', 'abilities_json', 'last_used_at', 'expires_at'];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return ['abilities_json' => 'array', 'last_used_at' => 'datetime', 'expires_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function can(string $ability): bool
    {
        $abilities = $this->abilities_json ?: [];

        return in_array('*', $abilities, true) || in_array($ability, $abilities, true);
    }

    public static function hashToken(string $plain): string
    {
        return hash('sha256', $plain);
    }
}
