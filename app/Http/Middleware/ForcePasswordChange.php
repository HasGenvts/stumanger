<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 首次登录必须改密：除了个人中心与退出，其它页面一律拦到改密页。
 */
class ForcePasswordChange
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->must_change_password
            && ! $request->routeIs('profile.*')
            && ! $request->routeIs('logout')
            && ! $request->routeIs('announcements.*')) {
            return redirect()->route('profile.edit')->with('error', '首次登录请先修改初始密码');
        }

        return $next($request);
    }
}
