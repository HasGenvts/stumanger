<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * 培养方案：某专业某年级某一版，毕业要求按课程类别拆成若干条最低学分。
 */
class Program extends Model
{
    public const CATEGORIES = ['必修', '选修', '通识', '实践'];

    protected $fillable = ['major_id', 'grade_year', 'name', 'total_credits', 'version', 'is_active'];

    protected function casts(): array
    {
        return ['total_credits' => 'float', 'is_active' => 'boolean'];
    }

    public function major(): BelongsTo
    {
        return $this->belongsTo(Major::class);
    }

    public function rules(): HasMany
    {
        return $this->hasMany(ProgramRule::class);
    }

    public function ruleMap(): array
    {
        $map = array_fill_keys(self::CATEGORIES, 0.0);
        foreach ($this->rules as $rule) {
            $map[$rule->category] = (float) $rule->min_credits;
        }

        return $map;
    }
}
