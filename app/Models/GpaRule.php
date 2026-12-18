<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** 绩点规则：按入学年级版本化，4.0 / 5.0 制各一张换算表 */
class GpaRule extends Model
{
    protected $fillable = ['grade_year', 'scale', 'table_json', 'is_active'];

    protected function casts(): array
    {
        return ['table_json' => 'array', 'is_active' => 'boolean'];
    }

    /** 默认 4.0 制换算表：下限分数 => 绩点 */
    public static function defaultTable(): array
    {
        return [90 => 4.0, 85 => 3.7, 82 => 3.3, 78 => 3.0, 75 => 2.7, 72 => 2.3, 68 => 2.0, 64 => 1.5, 60 => 1.0, 0 => 0];
    }

    public static function forGrade(?int $gradeYear): ?self
    {
        return static::where('is_active', true)
            ->where(fn ($q) => $q->where('grade_year', $gradeYear)->orWhereNull('grade_year'))
            ->orderByRaw('grade_year is null')   // 先精确匹配，再落到默认
            ->first();
    }
}
