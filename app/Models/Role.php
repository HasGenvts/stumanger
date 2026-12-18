<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    public const ADMIN = 'admin';
    public const TEACHER = 'teacher';
    public const STUDENT = 'student';

    protected $fillable = ['slug', 'name'];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function permissionRows(): HasMany
    {
        return $this->hasMany(RolePermission::class);
    }

    /** @return array<int, string> */
    public function permissionKeys(): array
    {
        return $this->permissionRows()->pluck('permission')->all();
    }

    public function syncPermissions(array $permissions): void
    {
        $this->permissionRows()->delete();

        foreach (array_unique($permissions) as $permission) {
            $this->permissionRows()->create(['permission' => $permission]);
        }
    }
}
