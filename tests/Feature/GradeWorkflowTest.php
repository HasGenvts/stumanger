<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseOffering;
use App\Models\Enrollment;
use App\Models\Role;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** 二期主流程：批量录入 → 提交 → 发布 → 学生可见；以及冲突、GPA、留痕、归档 */
class GradeWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function teacherWithCourse(string $name = '数据库'): array
    {
        $teacher = User::factory()->teacher()->create();
        $course = Course::factory()->create(['name' => $name, 'teacher_id' => $teacher->id, 'credit' => 4]);

        return [$teacher, $course, $course->currentOffering()];
    }

    public function test_teacher_bulk_saves_whole_class(): void
    {
        [$teacher, $course, $offering] = $this->teacherWithCourse();
        $students = User::factory()->student()->count(2)->create();
        $enrollments = $students->map(fn ($s) => Enrollment::factory()->create([
            'course_id' => $course->id, 'student_id' => $s->id,
        ]));

        $payload = ['rows' => []];
        foreach ($enrollments as $enrollment) {
            $payload['rows'][$enrollment->id] = [
                'usual_score' => 90, 'midterm_score' => 80, 'lab_score' => 85, 'final_score' => 88,
            ];
        }

        $this->actingAs($teacher)->post("/teacher/courses/{$course->id}/scores/bulk", $payload)
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame(86.2, $enrollments->first()->fresh()->total_score);
    }

    public function test_grade_flow_submit_then_publish(): void
    {
        [$teacher, $course, $offering] = $this->teacherWithCourse();
        $student = User::factory()->student()->create();
        $enrollment = Enrollment::factory()->create([
            'course_id' => $course->id, 'student_id' => $student->id,
            'usual_score' => 90, 'midterm_score' => 90, 'lab_score' => 90, 'final_score' => 90,
            'total_score' => 90,
        ]);

        // 提交前：教师提交
        $this->actingAs($teacher)->post("/teacher/courses/{$course->id}/scores/submit")
            ->assertSessionHas('status');

        $this->assertSame('submitted', $enrollment->fresh()->score_status);

        // 学生此时看不到（成绩单只列已发布）
        $this->actingAs($student)->get('/student/scores')->assertOk()->assertDontSee('数据库');

        // 教务发布
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post("/admin/offerings/{$offering->id}/grades/publish")
            ->assertSessionHas('status');

        $this->assertSame('published', $enrollment->fresh()->score_status);
        $this->assertSame('graded', $offering->fresh()->status);

        // 发布后学生能看到
        $this->actingAs($student)->get('/student/scores')->assertOk()->assertSee('数据库');
    }

    public function test_publishing_requires_submitted_grades(): void
    {
        [$teacher, $course, $offering] = $this->teacherWithCourse();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post("/admin/offerings/{$offering->id}/grades/publish")
            ->assertSessionHas('error');
    }

    public function test_published_score_cannot_be_edited_by_teacher(): void
    {
        [$teacher, $course] = $this->teacherWithCourse();
        $enrollment = Enrollment::factory()->create([
            'course_id' => $course->id, 'score_status' => 'published', 'total_score' => 88,
        ]);

        $this->actingAs($teacher)->put("/teacher/courses/{$course->id}/scores/{$enrollment->id}", [
            'usual_score' => 10,
        ])->assertSessionHas('error');

        $this->assertSame(88.0, $enrollment->fresh()->total_score);
    }

    public function test_score_changes_are_logged(): void
    {
        [$teacher, $course] = $this->teacherWithCourse();
        $enrollment = Enrollment::factory()->create(['course_id' => $course->id]);

        $this->actingAs($teacher)->put("/teacher/courses/{$course->id}/scores/{$enrollment->id}", [
            'usual_score' => 77,
        ]);

        $this->assertDatabaseHas('score_logs', [
            'enrollment_id' => $enrollment->id,
            'field' => 'usual_score',
            'new_value' => '77',
        ]);
    }

    public function test_enrollment_conflicts_are_blocked(): void
    {
        [$teacher, $courseA, $offeringA] = $this->teacherWithCourse('网络原理');
        $offeringA->update(['schedule' => '周二 3-4 节 · A305']);

        $courseB = Course::factory()->create(['name' => '操作系统', 'teacher_id' => $teacher->id]);
        $offeringB = $courseB->currentOffering();
        $offeringB->update(['schedule' => '周二 4-5 节 · B201']);

        $student = User::factory()->student()->create();

        $this->actingAs($student)->post("/student/courses/{$courseA->id}/enroll")->assertSessionHas('status');
        $this->actingAs($student)->post("/student/courses/{$courseB->id}/enroll")->assertSessionHas('error');

        $this->assertDatabaseMissing('enrollments', [
            'offering_id' => $offeringB->id,
            'student_id' => $student->id,
        ]);
    }

    public function test_gpa_is_shown_for_published_scores(): void
    {
        $student = User::factory()->student()->create();
        $course = Course::factory()->create(['name' => '线性代数', 'credit' => 3]);

        Enrollment::factory()->create([
            'course_id' => $course->id, 'student_id' => $student->id,
            'total_score' => 92, 'score_status' => 'published',
        ]);

        $this->actingAs($student)->get('/student/scores')
            ->assertOk()
            ->assertSee('4')  // 92 分 → 4.0 绩点
            ->assertSee('线性代数');
    }

    public function test_archived_semester_is_frozen_and_rolls_over(): void
    {
        $student = User::factory()->student()->create();
        $course = Course::factory()->create();
        $semester = Semester::current();
        $semester->archive();

        $this->assertTrue($semester->fresh()->isArchived());

        // 归档后新的选课落到新开的学期，不再写进已归档学期
        $this->actingAs($student)->post("/student/courses/{$course->id}/enroll")->assertSessionHas('status');

        $this->assertSame(0, $semester->offerings()->count());
        $this->assertNotSame($semester->id, Semester::current()->id);
    }

    public function test_admin_can_restore_deleted_course_from_trash(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create(['name' => '可恢复课程']);

        $this->actingAs($admin)->delete("/admin/courses/{$course->id}")->assertSessionHas('status');
        $this->assertSoftDeleted('courses', ['id' => $course->id]);

        $this->actingAs($admin)->post("/admin/trash/course/{$course->id}/restore")->assertSessionHas('status');
        $this->assertDatabaseHas('courses', ['id' => $course->id, 'deleted_at' => null]);
    }

    public function test_batch_import_creates_accounts_that_must_change_password(): void
    {
        $admin = User::factory()->admin()->create();
        Role::firstOrCreate(['slug' => 'student'], ['name' => '学生']);

        $this->actingAs($admin)->post('/admin/users/import', [
            'rows' => "s2001,王五,学生,2001,软件1班\ns2002,赵六,学生,2002,软件2班",
        ])->assertSessionHas('status');

        $user = User::where('username', 's2001')->firstOrFail();
        $this->assertTrue($user->must_change_password);
        $this->assertSame('2001', $user->student_no);
    }

    public function test_first_login_forces_password_change(): void
    {
        $user = User::factory()->student()->create(['must_change_password' => true]);

        $this->actingAs($user)->get('/student')->assertRedirect(route('profile.edit'));
        $this->actingAs($user)->get('/profile')->assertOk();
    }

    public function test_teacher_cannot_publish_grades(): void
    {
        [$teacher, $course, $offering] = $this->teacherWithCourse();

        $this->actingAs($teacher)->post("/admin/offerings/{$offering->id}/grades/publish")->assertForbidden();
    }

    public function test_health_endpoint_reports_ok(): void
    {
        $this->get('/health')->assertOk()->assertJsonPath('status', 'ok');
    }

    public function test_teacher_can_download_score_workbook(): void
    {
        [$teacher, $course] = $this->teacherWithCourse();
        Enrollment::factory()->create(['course_id' => $course->id]);

        $response = $this->actingAs($teacher)->get("/offerings/{$course->currentOffering()->id}/export/scores");

        $response->assertOk();
        $this->assertStringContainsString('spreadsheet', $response->headers->get('content-type'));
    }

    public function test_student_can_download_ics_timetable(): void
    {
        $student = User::factory()->student()->create();
        $course = Course::factory()->create();
        $course->currentOffering()->update(['schedule' => '周二 3-4 节 · B201']);
        Enrollment::factory()->create(['course_id' => $course->id, 'student_id' => $student->id]);

        $response = $this->actingAs($student)->get('/timetable.ics');

        $response->assertOk();
        $this->assertStringContainsString('BEGIN:VCALENDAR', $response->getContent());
    }
}
