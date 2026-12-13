<?php

namespace Database\Factories;

use App\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    protected static ?string $password = null;

    public function definition(): array
    {
        return [
            'username' => 'user_' . Str::random(8),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'role_id' => Role::firstOrCreate(['slug' => Role::STUDENT], ['name' => '学生'])->id,
            'student_no' => (string) fake()->numberBetween(1000, 9999),
            'class_name' => '软件工程1班',
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn () => [
            'role_id' => Role::firstOrCreate(['slug' => Role::ADMIN], ['name' => '教务管理员'])->id,
            'student_no' => null,
            'class_name' => null,
        ]);
    }

    public function teacher(): static
    {
        return $this->state(fn () => [
            'role_id' => Role::firstOrCreate(['slug' => Role::TEACHER], ['name' => '教师'])->id,
            'student_no' => null,
            'class_name' => null,
        ]);
    }

    public function student(): static
    {
        return $this->state(fn () => [
            'role_id' => Role::firstOrCreate(['slug' => Role::STUDENT], ['name' => '学生'])->id,
        ]);
    }
}
