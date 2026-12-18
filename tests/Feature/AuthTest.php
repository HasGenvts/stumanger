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

    public function test_registration_is_closed(): void
    {
        // 学生自助注册已下线，账号只能由教务创建
        $this->get('/register')->assertNotFound();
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

    public function test_account_locks_after_five_failed_attempts(): void
    {
        $user = User::factory()->student()->create(['username' => 'locked', 'password' => 'secret123']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['username' => 'locked', 'password' => 'wrong']);
        }

        $this->assertTrue($user->fresh()->isLocked());
        $this->assertGuest();

        // 锁定期内即使密码正确也进不去（换 IP 绕过节流，只看账号锁定本身）
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.9'])
            ->post('/login', ['username' => 'locked', 'password' => 'secret123'])
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_inactive_account_cannot_login(): void
    {
        User::factory()->student()->create([
            'username' => 'disabled',
            'password' => 'secret123',
            'is_active' => false,
        ]);

        $this->post('/login', ['username' => 'disabled', 'password' => 'secret123'])
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_root_redirects_to_dashboard(): void
    {
        $this->get('/')->assertRedirect('/dashboard');
    }
}
