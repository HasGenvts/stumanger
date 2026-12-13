<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_admin_pages(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($admin)->get('/admin/courses')->assertOk();
        $this->actingAs($admin)->get('/admin/scores')->assertOk();
    }

    public function test_student_is_forbidden_from_admin_area(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)->get('/admin')->assertForbidden();
        $this->actingAs($student)->get('/admin/courses')->assertForbidden();
        $this->actingAs($student)->get('/admin/scores')->assertForbidden();
    }

    public function test_teacher_is_forbidden_from_admin_area(): void
    {
        $teacher = User::factory()->teacher()->create();

        $this->actingAs($teacher)->get('/admin')->assertForbidden();
        $this->actingAs($teacher)->get('/admin/courses/create')->assertForbidden();
    }

    public function test_student_is_forbidden_from_teacher_area(): void
    {
        $student = User::factory()->student()->create();
        $course = Course::factory()->create();

        $this->actingAs($student)->get('/teacher')->assertForbidden();
        $this->actingAs($student)->get("/teacher/courses/{$course->id}/scores")->assertForbidden();
    }

    public function test_teacher_cannot_manage_another_teachers_course(): void
    {
        $owner = User::factory()->teacher()->create();
        $other = User::factory()->teacher()->create();
        $course = Course::factory()->create(['teacher_id' => $owner->id]);
        $enrollment = Enrollment::factory()->create(['course_id' => $course->id]);

        $this->actingAs($other)->get("/teacher/courses/{$course->id}/scores")->assertForbidden();

        $this->actingAs($other)->put("/teacher/courses/{$course->id}/scores/{$enrollment->id}", [
            'usual_score' => 100,
        ])->assertForbidden();
    }

    public function test_teacher_can_open_own_course(): void
    {
        $teacher = User::factory()->teacher()->create();
        $course = Course::factory()->create(['teacher_id' => $teacher->id]);

        $this->actingAs($teacher)->get('/teacher')->assertOk();
        $this->actingAs($teacher)->get("/teacher/courses/{$course->id}/scores")->assertOk();
    }

    public function test_dashboard_redirects_each_role_to_own_home(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();

        $this->actingAs($admin)->get('/dashboard')->assertRedirect(route('admin.dashboard'));
        $this->actingAs($teacher)->get('/dashboard')->assertRedirect(route('teacher.dashboard'));
        $this->actingAs($student)->get('/dashboard')->assertRedirect(route('student.dashboard'));
    }

}
