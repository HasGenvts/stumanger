<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * 端到端点击验收时暴露的三类反馈问题：
 * 1. 越界分数被浏览器原生校验静默拦下，用户看不到任何提示；
 * 2. 403 落到 Laravel 默认白页，风格断裂且没有返回入口；
 * 3. 中文界面里出现英文校验文案。
 */
class UiFeedbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_out_of_range_score_shows_chinese_error_instead_of_silent_failure(): void
    {
        $teacher = User::factory()->teacher()->create();
        $course = Course::factory()->create(['teacher_id' => $teacher->id]);
        $enrollment = Enrollment::factory()->create(['course_id' => $course->id]);

        $response = $this->actingAs($teacher)->from("/teacher/courses/{$course->id}/scores")
            ->put("/teacher/courses/{$course->id}/scores/{$enrollment->id}", [
                'usual_score' => 90,
                'midterm_score' => 90,
                'lab_score' => 150,
                'final_score' => 90,
            ]);

        $response->assertSessionHasErrors(['lab_score']);
        $this->assertSame('实验成绩必须在 0 到 100 之间。', session('errors')->first('lab_score'));
        $this->assertNull($enrollment->fresh()->lab_score);
    }

    public function test_forbidden_page_uses_custom_layout_with_way_back(): void
    {
        $student = User::factory()->student()->create();

        $response = $this->actingAs($student)->get('/admin');

        $response->assertForbidden();
        $response->assertSee('没有访问该页面的权限');
        $response->assertSee('回到工作台');
        // 不再落到 Laravel 默认的极简错误页
        $response->assertDontSee('Forbidden', false);
    }

    public function test_register_validation_message_is_chinese(): void
    {
        $response = $this->from('/register')->post('/register', [
            'username' => 'e2e_user',
            'name' => '验收同学',
            'password' => '123',
            'password_confirmation' => '123',
        ]);

        $response->assertSessionHasErrors(['password']);
        $this->assertSame('密码至少要有 8 个字符。', session('errors')->first('password'));
    }

    public function test_score_form_is_valid_html_and_skips_native_bubble(): void
    {
        $teacher = User::factory()->teacher()->create();
        $course = Course::factory()->create(['teacher_id' => $teacher->id]);
        $enrollment = Enrollment::factory()->create(['course_id' => $course->id]);

        $response = $this->actingAs($teacher)->get("/teacher/courses/{$course->id}/scores");

        $response->assertOk();
        // 输入框通过 form 属性关联表单，避免 form 跨 td 的非法嵌套
        $response->assertSee('form="score-form-' . $enrollment->id . '"', false);
        $response->assertSee('novalidate', false);
    }

    public function test_partial_score_message_says_total_pending(): void
    {
        $teacher = User::factory()->teacher()->create();
        $course = Course::factory()->create(['teacher_id' => $teacher->id]);
        $enrollment = Enrollment::factory()->create(['course_id' => $course->id]);

        $response = $this->actingAs($teacher)->from("/teacher/courses/{$course->id}/scores")
            ->put("/teacher/courses/{$course->id}/scores/{$enrollment->id}", [
                'usual_score' => 90,
                'midterm_score' => 90,
                'lab_score' => '',
                'final_score' => 90,
            ]);

        $response->assertSessionHas('status');
        $this->assertStringContainsString('总评待补全', session('status'));
        $this->assertNull($enrollment->fresh()->total_score);
    }
}