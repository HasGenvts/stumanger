<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_is_accessible(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('学生成绩管理系统')
            ->assertSee('登录');
    }

    public function test_register_page_is_accessible(): void
    {
        $this->get('/register')->assertOk()->assertSee('注册');
    }

    public function test_admin_is_redirected_to_admin_dashboard(): void
    {
        $admin = User::factory()->admin()->create(['username' => 'admin', 'password' => 'secret123']);

        $this->post('/login', ['username' => 'admin', 'password' => 'secret123'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_teacher_is_redirected_to_teacher_dashboard(): void
    {
        User::factory()->teacher()->create(['username' => 'tea', 'password' => 'secret123']);

        $this->post('/login', ['username' => 'tea', 'password' => 'secret123'])
            ->assertRedirect(route('teacher.dashboard'));
    }

    public function test_student_is_redirected_to_student_dashboard(): void
    {
        User::factory()->student()->create(['username' => 'stu', 'password' => 'secret123']);

        $this->post('/login', ['username' => 'stu', 'password' => 'secret123'])
            ->assertRedirect(route('student.dashboard'));
    }

    public function test_login_fails_with_wrong_password(): void
    {
        User::factory()->admin()->create(['username' => 'admin', 'password' => 'secret123']);

        $this->post('/login', ['username' => 'admin', 'password' => 'wrong-password'])
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_login_fails_with_unknown_user(): void
    {
        $this->post('/login', ['username' => 'nobody', 'password' => 'whatever'])
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_login_requires_username_and_password(): void
    {
        $this->post('/login', [])->assertSessionHasErrors(['username', 'password']);
    }

    public function test_password_is_not_stored_in_plain_text(): void
    {
        $user = User::factory()->admin()->create(['username' => 'admin', 'password' => 'secret123']);

        $this->assertNotSame('secret123', $user->password);
        $this->assertTrue(password_verify('secret123', $user->password));
    }

    public function test_logout_clears_session(): void
    {
        $user = User::factory()->student()->create();

        $this->actingAs($user)->post('/logout')->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_guest_cannot_open_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/admin')->assertRedirect(route('login'));
        $this->get('/student')->assertRedirect(route('login'));
    }

    public function test_authenticated_user_is_redirected_away_from_login_page(): void
    {
        $user = User::factory()->student()->create();

        $this->actingAs($user)->get('/login')->assertRedirect();
    }

    public function test_registration_creates_student_and_logs_in(): void
    {
        $response = $this->post('/register', [
            'username' => 'newbie',
            'name' => '新同学',
            'student_no' => '2024001',
            'class_name' => '软件工程1班',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('student.dashboard'));

        $user = User::where('username', 'newbie')->firstOrFail();
        $this->assertTrue($user->isStudent());
        $this->assertFalse($user->isAdmin());
        $this->assertAuthenticatedAs($user);
    }

    public function test_registration_cannot_grant_admin_role(): void
    {
        $this->post('/register', [
            'username' => 'sneaky',
            'name' => '想当管理员',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role_id' => 1,
            'role' => 'admin',
        ])->assertRedirect(route('student.dashboard'));

        $user = User::where('username', 'sneaky')->firstOrFail();
        $this->assertTrue($user->isStudent());
        $this->assertFalse($user->isAdmin());
    }

    public function test_registration_rejects_duplicate_username(): void
    {
        User::factory()->student()->create(['username' => 'taken']);

        $this->post('/register', [
            'username' => 'taken',
            'name' => '重复',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('username');
    }

    public function test_registration_rejects_short_or_unconfirmed_password(): void
    {
        $this->post('/register', [
            'username' => 'shorty',
            'name' => '短密码',
            'password' => '123',
            'password_confirmation' => '123',
        ])->assertSessionHasErrors('password');

        $this->post('/register', [
            'username' => 'mismatch',
            'name' => '不一致',
            'password' => 'password123',
            'password_confirmation' => 'password456',
        ])->assertSessionHasErrors('password');
    }

    public function test_root_redirects_to_dashboard(): void
    {
        $this->get('/')->assertRedirect('/dashboard');
    }
}
