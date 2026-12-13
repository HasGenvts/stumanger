<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 角色网关：路由上声明 role:admin 或 role:admin,teacher 即可限制访问。
 * 未登录交给 auth 中间件处理，这里只做已登录用户的角色校验。
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        abort_unless($user !== null, 401);
        abort_unless(in_array($user->role?->slug, $roles, true), 403, '没有访问该页面的权限');

        return $next($request);
    }
}
