<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Announcement extends Model
{
    use SoftDeletes;

    protected $fillable = ['title', 'body', 'audience', 'is_pinned', 'created_by', 'published_at'];

    protected function casts(): array
    {
        return [
            'is_pinned' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reads(): HasMany
    {
        return $this->hasMany(AnnouncementRead::class);
    }

    public static function audiences(): array
    {
        return ['all' => '全体', 'student' => '学生', 'teacher' => '教师'];
    }

    /** 某角色可见的公告 */
    public function scopeVisibleTo($query, ?User $user)
    {
        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        $audience = match (true) {
            $user->isAdmin() => null,
            $user->isTeacher() => 'teacher',
            default => 'student',
        };

        return $query->where(function ($q) use ($audience) {
            $q->where('audience', 'all');
            if ($audience) {
                $q->orWhere('audience', $audience);
            }
        });
    }

    public function isReadBy(User $user): bool
    {
        return $this->reads()->where('user_id', $user->id)->exists();
    }
}
