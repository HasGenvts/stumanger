<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\ScoreWeight;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScoreManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    /** 新建课程并写入指定权重 */
    private function courseWithWeight(float $u, float $m, float $l, float $f): Course
    {
        $course = Course::factory()->create();
        ScoreWeight::create([
            'course_id' => $course->id,
            'usual' => $u, 'midterm' => $m, 'lab' => $l, 'final' => $f,
        ]);

        return $course->fresh();
    }

    public function test_admin_score_list_shows_enrollments(): void
    {
        $course = Course::factory()->create(['name' => '线性代数']);
        $student = User::factory()->student()->create(['name' => '张三']);
        Enrollment::factory()->create(['course_id' => $course->id, 'student_id' => $student->id]);

        $this->actingAs($this->admin())->get('/admin/scores')
            ->assertOk()
            ->assertSee('线性代数')
            ->assertSee('张三');
    }

    public function test_admin_can_filter_scores_by_course(): void
    {
        $a = Course::factory()->create(['name' => '过滤课程A']);
        $b = Course::factory()->create(['name' => '过滤课程B']);
        $studentA = User::factory()->student()->create(['name' => '甲同学']);
        $studentB = User::factory()->student()->create(['name' => '乙同学']);
        Enrollment::factory()->create(['course_id' => $a->id, 'student_id' => $studentA->id]);
        Enrollment::factory()->create(['course_id' => $b->id, 'student_id' => $studentB->id]);

        // 下拉框里会列出全部课程，所以按学生行来验证筛选结果
        $this->actingAs($this->admin())->get('/admin/scores?course_id=' . $a->id)
            ->assertOk()
            ->assertSee('甲同学')
            ->assertDontSee('乙同学');
    }

    public function test_total_score_is_calculated_automatically(): void
    {
        $course = $this->courseWithWeight(0.2, 0.2, 0.2, 0.4);
        $enrollment = Enrollment::factory()->create(['course_id' => $course->id]);

        $this->actingAs($this->admin())->put("/admin/scores/{$enrollment->id}", [
            'usual_score' => 90,
            'midterm_score' => 80,
            'lab_score' => 70,
            'final_score' => 60,
        ])->assertRedirect(route('admin.scores.index', ['course_id' => $course->id]));

        // 90*0.2 + 80*0.2 + 70*0.2 + 60*0.4 = 72
        $this->assertEqualsWithDelta(72.0, $enrollment->fresh()->total_score, 0.001);
    }

    public function test_custom_weight_is_applied(): void
    {
        $course = $this->courseWithWeight(0.1, 0.1, 0.3, 0.5);
        $enrollment = Enrollment::factory()->create(['course_id' => $course->id]);

        $this->actingAs($this->admin())->put("/admin/scores/{$enrollment->id}", [
            'usual_score' => 100,
            'midterm_score' => 90,
            'lab_score' => 80,
            'final_score' => 70,
        ]);

        // 10 + 9 + 24 + 35 = 78
        $this->assertEqualsWithDelta(78.0, $enrollment->fresh()->total_score, 0.001);
    }

    public function test_partial_scores_leave_total_empty(): void
    {
        $course = $this->courseWithWeight(0.2, 0.2, 0.2, 0.4);
        $enrollment = Enrollment::factory()->create(['course_id' => $course->id]);

        $this->actingAs($this->admin())->put("/admin/scores/{$enrollment->id}", [
            'usual_score' => 90,
            'midterm_score' => 80,
            'lab_score' => 70,
            'final_score' => null,
        ]);

        $this->assertNull($enrollment->fresh()->total_score);
    }

    public function test_score_out_of_range_is_rejected(): void
    {
        $course = $this->courseWithWeight(0.2, 0.2, 0.2, 0.4);
        $enrollment = Enrollment::factory()->create(['course_id' => $course->id]);

        $this->actingAs($this->admin())->put("/admin/scores/{$enrollment->id}", [
            'usual_score' => 110,
            'midterm_score' => -5,
        ])->assertSessionHasErrors(['usual_score', 'midterm_score']);
    }

    public function test_non_numeric_score_is_rejected(): void
    {
        $course = $this->courseWithWeight(0.2, 0.2, 0.2, 0.4);
        $enrollment = Enrollment::factory()->create(['course_id' => $course->id]);

        $this->actingAs($this->admin())->put("/admin/scores/{$enrollment->id}", [
            'usual_score' => 'abc',
        ])->assertSessionHasErrors('usual_score');
    }

    public function test_update_weight_recalculates_all_totals(): void
    {
        $course = $this->courseWithWeight(0.2, 0.2, 0.2, 0.4);
        $enrollments = Enrollment::factory()->count(3)->create(['course_id' => $course->id]);

        foreach ($enrollments as $enrollment) {
            $enrollment->fill([
                'usual_score' => 90, 'midterm_score' => 80, 'lab_score' => 70, 'final_score' => 60,
            ])->save();
            $enrollment->recalculate();
            $this->assertEqualsWithDelta(72.0, $enrollment->fresh()->total_score, 0.001);
        }

        $this->actingAs($this->admin())->put("/admin/courses/{$course->id}/weights", [
            'usual' => 0.25, 'midterm' => 0.25, 'lab' => 0.25, 'final' => 0.25,
        ])->assertRedirect(route('admin.courses.index'));

        foreach ($enrollments as $enrollment) {
            $this->assertEqualsWithDelta(75.0, $enrollment->fresh()->total_score, 0.001);
        }
    }

    public function test_weight_sum_must_equal_one(): void
    {
        $course = $this->courseWithWeight(0.2, 0.2, 0.2, 0.4);

        $this->actingAs($this->admin())->put("/admin/courses/{$course->id}/weights", [
            'usual' => 0.3, 'midterm' => 0.3, 'lab' => 0.3, 'final' => 0.3,
        ])->assertSessionHasErrors('usual');

        $this->assertEqualsWithDelta(0.2, $course->fresh()->weights->usual, 0.001);
    }

    public function test_weight_cannot_exceed_one(): void
    {
        $course = $this->courseWithWeight(0.2, 0.2, 0.2, 0.4);

        $this->actingAs($this->admin())->put("/admin/courses/{$course->id}/weights", [
            'usual' => 1.5, 'midterm' => 0, 'lab' => 0, 'final' => 0,
        ])->assertSessionHasErrors('usual');
    }

    public function test_teacher_can_update_own_course_score(): void
    {
        $teacher = User::factory()->teacher()->create();
        $course = $this->courseWithWeight(0.2, 0.2, 0.2, 0.4);
        $course->update(['teacher_id' => $teacher->id]);
        $enrollment = Enrollment::factory()->create(['course_id' => $course->id]);

        $this->actingAs($teacher)->put("/teacher/courses/{$course->id}/scores/{$enrollment->id}", [
            'usual_score' => 88,
            'midterm_score' => 88,
            'lab_score' => 88,
            'final_score' => 88,
        ])->assertRedirect();

        $this->assertEqualsWithDelta(88.0, $enrollment->fresh()->total_score, 0.001);
    }

    public function test_teacher_cannot_update_enrollment_of_other_course(): void
    {
        $teacher = User::factory()->teacher()->create();
        $own = $this->courseWithWeight(0.2, 0.2, 0.2, 0.4);
        $own->update(['teacher_id' => $teacher->id]);
        $other = $this->courseWithWeight(0.2, 0.2, 0.2, 0.4);
        $enrollment = Enrollment::factory()->create(['course_id' => $other->id]);

        $this->actingAs($teacher)->put("/teacher/courses/{$own->id}/scores/{$enrollment->id}", [
            'usual_score' => 100,
        ])->assertNotFound();
    }

    public function test_student_cannot_submit_scores(): void
    {
        $student = User::factory()->student()->create();
        $course = $this->courseWithWeight(0.2, 0.2, 0.2, 0.4);
        $enrollment = Enrollment::factory()->create([
            'course_id' => $course->id,
            'student_id' => $student->id,
        ]);

        $this->actingAs($student)->put("/admin/scores/{$enrollment->id}", [
            'usual_score' => 100,
        ])->assertForbidden();

        $this->assertNull($enrollment->fresh()->total_score);
    }

    public function test_missing_weight_falls_back_to_default(): void
    {
        $course = Course::factory()->create(); // 没有任何 ScoreWeight 记录
        $enrollment = Enrollment::factory()->create(['course_id' => $course->id]);

        $this->actingAs($this->admin())->put("/admin/scores/{$enrollment->id}", [
            'usual_score' => 90, 'midterm_score' => 90, 'lab_score' => 90, 'final_score' => 90,
        ]);

        $this->assertEqualsWithDelta(90.0, $enrollment->fresh()->total_score, 0.001);
    }
}
