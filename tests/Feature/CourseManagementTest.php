<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\ScoreWeight;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_admin_sees_course_list(): void
    {
        $course = Course::factory()->create(['name' => '编译原理']);

        $this->actingAs($this->admin())->get('/admin/courses')
            ->assertOk()
            ->assertSee('编译原理');
    }

    public function test_admin_can_create_course_with_default_weight(): void
    {
        $teacher = User::factory()->teacher()->create(['name' => '王老师']);

        $this->actingAs($this->admin())->post('/admin/courses', [
            'name' => '操作系统',
            'teacher_id' => $teacher->id,
            'description' => '进程、内存与文件系统',
        ])->assertRedirect(route('admin.courses.index'))
          ->assertSessionHas('status');

        $course = Course::where('name', '操作系统')->firstOrFail();
        $this->assertSame($teacher->id, $course->teacher_id);

        $weight = $course->weights;
        $this->assertNotNull($weight);
        $this->assertEqualsWithDelta(0.2, $weight->usual, 0.001);
        $this->assertEqualsWithDelta(0.2, $weight->midterm, 0.001);
        $this->assertEqualsWithDelta(0.2, $weight->lab, 0.001);
        $this->assertEqualsWithDelta(0.4, $weight->final, 0.001);
        $this->assertTrue($weight->isBalanced());
    }

    public function test_course_can_be_created_without_teacher(): void
    {
        $this->actingAs($this->admin())->post('/admin/courses', [
            'name' => '待分配课程',
        ])->assertRedirect(route('admin.courses.index'));

        $this->assertNull(Course::where('name', '待分配课程')->firstOrFail()->teacher_id);
    }

    public function test_course_name_is_required(): void
    {
        $this->actingAs($this->admin())->post('/admin/courses', ['name' => ''])
            ->assertSessionHasErrors('name');

        $this->assertSame(0, Course::count());
    }

    public function test_course_name_must_be_unique(): void
    {
        Course::factory()->create(['name' => '数据结构']);

        $this->actingAs($this->admin())->post('/admin/courses', ['name' => '数据结构'])
            ->assertSessionHasErrors('name');

        $this->assertSame(1, Course::where('name', '数据结构')->count());
    }

    public function test_teacher_must_be_a_teacher_role_user(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($this->admin())->post('/admin/courses', [
            'name' => '冒名课程',
            'teacher_id' => $student->id,
        ])->assertSessionHasErrors('teacher_id');

        $this->assertSame(0, Course::count());
    }

    public function test_teacher_id_must_exist(): void
    {
        $this->actingAs($this->admin())->post('/admin/courses', [
            'name' => '幽灵课程',
            'teacher_id' => 99999,
        ])->assertSessionHasErrors('teacher_id');
    }

    public function test_admin_can_update_course(): void
    {
        $course = Course::factory()->create(['name' => '旧名字']);
        $teacher = User::factory()->teacher()->create();

        $this->actingAs($this->admin())->put("/admin/courses/{$course->id}", [
            'name' => '新名字',
            'teacher_id' => $teacher->id,
            'description' => '改过的简介',
        ])->assertRedirect(route('admin.courses.index'));

        $course->refresh();
        $this->assertSame('新名字', $course->name);
        $this->assertSame($teacher->id, $course->teacher_id);
        $this->assertSame('改过的简介', $course->description);
    }

    public function test_admin_can_delete_course_and_its_enrollments(): void
    {
        $course = Course::factory()->create();
        Enrollment::factory()->count(2)->create(['course_id' => $course->id]);
        ScoreWeight::create([
            'course_id' => $course->id,
            'usual' => 0.2, 'midterm' => 0.2, 'lab' => 0.2, 'final' => 0.4,
        ]);

        $this->actingAs($this->admin())->delete("/admin/courses/{$course->id}")
            ->assertRedirect(route('admin.courses.index'));

        $this->assertDatabaseMissing('courses', ['id' => $course->id]);
        $this->assertDatabaseMissing('enrollments', ['course_id' => $course->id]);
        $this->assertDatabaseMissing('score_weights', ['course_id' => $course->id]);
    }

    public function test_non_admin_cannot_create_course(): void
    {
        $teacher = User::factory()->teacher()->create();

        $this->actingAs($teacher)->post('/admin/courses', ['name' => '越权课程'])
            ->assertForbidden();

        $this->assertSame(0, Course::count());
    }

    public function test_course_edit_page_shows_current_values(): void
    {
        $course = Course::factory()->create(['name' => '计算机网络']);

        $this->actingAs($this->admin())->get("/admin/courses/{$course->id}/edit")
            ->assertOk()
            ->assertSee('计算机网络');
    }

    public function test_course_list_renders_pagination_when_many_courses(): void
    {
        // 超过一页（15 条）才会渲染分页组件，防止分页视图缺失这类回归
        Course::factory()->count(18)->create();

        $this->actingAs($this->admin())->get('/admin/courses')
            ->assertOk()
            ->assertSee('下一页');
    }
}
