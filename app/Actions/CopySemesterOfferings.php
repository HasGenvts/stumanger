<?php

namespace App\Actions;

use App\Models\Semester;
use App\Models\User;
use App\Support\Audit;
use DomainException;

/** 按上学期开课一键复制到新学期 */
class CopySemesterOfferings
{
    public function handle(Semester $source, Semester $target, User $admin): int
    {
        if ($source->id === $target->id) {
            throw new DomainException('源学期和目标学期不能是同一个');
        }

        if ($target->isArchived()) {
            throw new DomainException('目标学期已归档，不能开课');
        }

        $count = 0;

        foreach ($source->offerings()->with('weights')->get() as $offering) {
            $offering->copyTo($target);
            $count++;
        }

        Audit::record('offering.copied', $target, "复制开课：{$source->name} → {$target->name}（{$count} 门）", [
            'count' => $count,
        ], $admin);

        return $count;
    }
}
