<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseOffering;
use App\Models\Enrollment;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** 一期改造：学期/开课实例 + 流程约束 */
class SemesterFlowTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function student(): User
    {
        return User::factory()->student()->create();
    }

    public function test_course_creation_opens_offering_in_current_semester(): void
    {
        $this->actingAs($this->admin())->post('/admin/courses', [
            'name' => '编译原理',
            'credit' => 3.5,
        ])->assertRedirect();

        $course = Course::where('name', '编译原理')->firstOrFail();
        $offering = $course->offerings()->firstOrFail();

        $this->assertSame(Semester::current()->id, $offering->semester_id);
        $this->assertEqualsWithDelta(3.5, $course->credit, 0.001);
        // 默认权重也要落到开课实例上
        $this->assertEqualsWithDelta(0.4, $offering->weightConfig()->final, 0.001);
    }

    public function test_enrollment_binds_offering_and_course(): void
    {
        $student = $this->student();
        $course = Course::factory()->create();

        $this->actingAs($student)->post("/student/courses/{$course->id}/enroll")->assertRedirect();

        $enrollment = Enrollment::where('student_id', $student->id)->firstOrFail();
        $this->assertSame($course->currentOffering()->id, $enrollment->offering_id);
        $this->assertSame($course->id, $enrollment->course_id);
        $this->assertSame(Enrollment::STATUS_ENROLLED, $enrollment->status);
    }

    public function test_withdraw_keeps_record_and_blocks_after_score(): void
    {
        $student = $this->student();
        $course = Course::factory()->create();
        $enrollment = Enrollment::factory()->create([
            'course_id' => $course->id,
            'student_id' => $student->id,
            'total_score' => 88,
        ]);

        $this->actingAs($student)->delete("/student/courses/{$course->id}/unenroll")
            ->assertSessionHas('error');

        $this->assertSame(Enrollment::STATUS_ENROLLED, $enrollment->fresh()->status);

        // 清掉成绩后可以退，记录保留
        $enrollment->forceFill(['total_score' => null])->save();
        $this->actingAs($student)->delete("/student/courses/{$course->id}/unenroll")
            ->assertSessionHas('status');

        $fresh = $enrollment->fresh();
        $this->assertSame(Enrollment::STATUS_WITHDRAWN, $fresh->status);
        $this->assertNotNull($fresh->withdrawn_at);
    }

    public function test_withdrawn_student_can_enroll_again_on_same_record(): void
    {
        $student = $this->student();
        $course = Course::factory()->create();
        $enrollment = Enrollment::factory()->create([
            'course_id' => $course->id,
            'student_id' => $student->id,
        ]);
        $enrollment->withdraw();

        $this->actingAs($student)->post("/student/courses/{$course->id}/enroll")->assertSessionHas('status');

        $this->assertSame(1, Enrollment::where('course_id', $course->id)->count());
        $this->assertSame(Enrollment::STATUS_ENROLLED, $enrollment->fresh()->status);
    }

    public function test_capacity_limit_blocks_enrollment(): void
    {
        $owner = $this->student();
        $course = Course::factory()->create();
        $offering = $course->currentOffering();
        $offering->update(['capacity' => 1]);

        Enrollment::factory()->create(['course_id' => $course->id, 'student_id' => $owner->id]);

        $late = $this->student();
        $this->actingAs($late)->post("/student/courses/{$course->id}/enroll")->assertSessionHas('error');

        $this->assertNull(Enrollment::where('student_id', $late->id)->first());
    }

    public function test_withdraw_deadline_blocks_unenroll(): void
    {
        $student = $this->student();
        $course = Course::factory()->create();
        $course->currentOffering()->update(['withdraw_end' => now()->subDay()]);

        Enrollment::factory()->create(['course_id' => $course->id, 'student_id' => $student->id]);

        $this->actingAs($student)->delete("/student/courses/{$course->id}/unenroll")
            ->assertSessionHas('error');
    }

    public function test_offering_status_hides_enrollment_button(): void
    {
        $student = $this->student();
        $course = Course::factory()->create();
        $course->currentOffering()->update(['status' => CourseOffering::STATUS_CLOSED]);

        $this->actingAs($student)->post("/student/courses/{$course->id}/enroll")->assertSessionHas('error');
        $this->assertSame(0, Enrollment::count());
    }

    public function test_login_is_throttled_after_five_attempts(): void
    {
        $this->student();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['username' => 'nobody', 'password' => 'wrong-pass']);
        }

        $this->post('/login', ['username' => 'nobody', 'password' => 'wrong-pass'])
            ->assertStatus(429);
    }

    public function test_admin_cannot_create_duplicate_student_no(): void
    {
        User::factory()->student()->create(['student_no' => '1001']);
        $admin = User::factory()->admin()->create();
        $role = \App\Models\Role::firstOrCreate(['slug' => 'student'], ['name' => '学生']);

        $this->actingAs($admin)->post('/admin/users', [
            'username' => 'brand-new',
            'name' => '新生',
            'role_id' => $role->id,
            'student_no' => '1001',
        ])->assertSessionHasErrors('student_no');
    }

    public function test_user_can_change_own_password(): void
    {
        $user = $this->student();

        $this->actingAs($user)->put('/profile/password', [
            'current_password' => 'password',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertRedirect(route('profile.edit'));

        $this->assertTrue(Hash::check('new-password-123', $user->fresh()->password));
    }

    public function test_profile_rejects_wrong_current_password(): void
    {
        $user = $this->student();

        $this->actingAs($user)->put('/profile/password', [
            'current_password' => 'not-my-password',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertSessionHasErrors('current_password');
    }
}
