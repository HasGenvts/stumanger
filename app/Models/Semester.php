<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Semester extends Model
{
    use HasFactory;

    public const DEFAULT_NAME = '2026-2027 秋季学期';

    public const STATUS_OPEN = 'open';
    public const STATUS_ARCHIVED = 'archived';

    protected $fillable = ['name', 'starts_on', 'ends_on', 'is_current', 'status', 'archived_at'];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'is_current' => 'boolean',
            'archived_at' => 'datetime',
        ];
    }

    public function offerings(): HasMany
    {
        return $this->hasMany(CourseOffering::class);
    }

    public function isArchived(): bool
    {
        return $this->status === self::STATUS_ARCHIVED;
    }

    /** 归档：成绩与开课全部转只读 */
    public function archive(): void
    {
        $this->forceFill([
            'status' => self::STATUS_ARCHIVED,
            'archived_at' => now(),
            'is_current' => false,
        ])->save();

        $this->offerings()->update(['status' => CourseOffering::STATUS_ARCHIVED]);
    }

    public function reopen(): void
    {
        $this->forceFill(['status' => self::STATUS_OPEN, 'archived_at' => null])->save();
        $this->offerings()->where('status', CourseOffering::STATUS_ARCHIVED)
            ->update(['status' => CourseOffering::STATUS_GRADED]);
    }

    /** 当前学期；没有开放学期时自动建一个默认学期，保证系统随时可用 */
    public static function current(): self
    {
        $existing = static::query()->where('is_current', true)->where('status', self::STATUS_OPEN)->first()
            ?? static::query()->where('status', self::STATUS_OPEN)->orderByDesc('id')->first();

        if ($existing) {
            return $existing;
        }

        // 默认学期名可能已被归档学期占用，加序号避免唯一键冲突
        $name = static::DEFAULT_NAME;
        $seq = 2;
        while (static::query()->where('name', $name)->exists()) {
            $name = static::DEFAULT_NAME . '（第' . $seq . '期）';
            $seq++;
        }

        return static::create([
            'name' => $name,
            'starts_on' => '2026-09-01',
            'ends_on' => '2027-01-15',
            'is_current' => true,
            'status' => self::STATUS_OPEN,
        ]);
    }

    public function __toString(): string
    {
        return $this->name;
    }
}
