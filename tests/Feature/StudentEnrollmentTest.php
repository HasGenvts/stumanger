<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentEnrollmentTest extends TestCase
{
    use RefreshDatabase;

    private function student(): User
    {
        return User::factory()->student()->create();
    }

    public function test_student_can_enroll_in_course(): void
    {
        $student = $this->student();
        $course = Course::factory()->create(['name' => '概率论']);

        $this->actingAs($student)->post("/student/courses/{$course->id}/enroll")
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('enrollments', [
            'course_id' => $course->id,
            'student_id' => $student->id,
        ]);
    }

    public function test_enrolling_twice_does_not_duplicate(): void
    {
        $student = $this->student();
        $course = Course::factory()->create();

        $this->actingAs($student)->post("/student/courses/{$course->id}/enroll");
        $this->actingAs($student)->post("/student/courses/{$course->id}/enroll");

        $this->assertSame(1, Enrollment::where('course_id', $course->id)
            ->where('student_id', $student->id)
            ->count());
    }

    public function test_student_can_unenroll(): void
    {
        $student = $this->student();
        $course = Course::factory()->create();
        Enrollment::factory()->create(['course_id' => $course->id, 'student_id' => $student->id]);

        $this->actingAs($student)->delete("/student/courses/{$course->id}/unenroll")
            ->assertRedirect();

        // 退选改为软退选：记录保留，状态置为 withdrawn
        $this->assertDatabaseHas('enrollments', [
            'course_id' => $course->id,
            'student_id' => $student->id,
            'status' => Enrollment::STATUS_WITHDRAWN,
        ]);
        $this->assertSame(0, Enrollment::where('course_id', $course->id)
            ->where('student_id', $student->id)
            ->active()
            ->count());
    }

    public function test_unenroll_without_enrollment_is_harmless(): void
    {
        $student = $this->student();
        $course = Course::factory()->create();

        $this->actingAs($student)->delete("/student/courses/{$course->id}/unenroll")
            ->assertRedirect()
            ->assertSessionHas('status');
    }

    public function test_student_only_sees_own_scores(): void
    {
        $me = $this->student();
        $other = User::factory()->student()->create(['name' => '另一位同学']);

        $myCourse = Course::factory()->create(['name' => '我的课程']);
        $otherCourse = Course::factory()->create(['name' => '别人的课程']);

        Enrollment::factory()->create(['course_id' => $myCourse->id, 'student_id' => $me->id, 'score_status' => 'published']);
        Enrollment::factory()->create(['course_id' => $otherCourse->id, 'student_id' => $other->id, 'score_status' => 'published']);

        $this->actingAs($me)->get('/student/scores')
            ->assertOk()
            ->assertSee('我的课程')
            ->assertDontSee('别人的课程');
    }

    public function test_student_cannot_unenroll_other_student(): void
    {
        $me = $this->student();
        $other = User::factory()->student()->create();
        $course = Course::factory()->create();
        Enrollment::factory()->create(['course_id' => $course->id, 'student_id' => $other->id]);

        $this->actingAs($me)->delete("/student/courses/{$course->id}/unenroll");

        // 别人的选课记录必须还在
        $this->assertDatabaseHas('enrollments', [
            'course_id' => $course->id,
            'student_id' => $other->id,
        ]);
    }

    public function test_course_list_marks_enrolled_courses(): void
    {
        $student = $this->student();
        $course = Course::factory()->create(['name' => '已选课程']);

        $this->actingAs($student)->post("/student/courses/{$course->id}/enroll");

        $this->actingAs($student)->get('/student/courses')
            ->assertOk()
            ->assertSee('已选课程')
            ->assertSee('退选');
    }

    public function test_unenroll_uses_inline_confirm_instead_of_native_dialog(): void
    {
        // 原生 window.confirm 在远程桌面/内嵌浏览器里会阻塞页面渲染，退选必须走二次点击确认
        $student = $this->student();
        $course = Course::factory()->create();
        Enrollment::factory()->create(['course_id' => $course->id, 'student_id' => $student->id]);

        $this->actingAs($student)->get('/student/courses')
            ->assertOk()
            ->assertSee('data-arm-label', false)
            ->assertDontSee("return confirm(", false);
    }
}
