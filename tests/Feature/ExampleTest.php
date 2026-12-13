<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /** 首页会按角色分流，未登录时先跳转到 dashboard 再由 auth 拦截 */
    public function test_root_redirects(): void
    {
        $this->get('/')->assertRedirect('/dashboard');
    }
}
