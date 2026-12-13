<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Course>
 */
class CourseFactory extends Factory
{
    protected $model = Course::class;

    public function definition(): array
    {
        return [
            'name' => '课程_' . Str::random(6),
            'teacher_id' => User::factory()->teacher(),
            'description' => fake()->sentence(),
        ];
    }

    /** 不带授课教师 */
    public function withoutTeacher(): static
    {
        return $this->state(fn () => ['teacher_id' => null]);
    }
}
