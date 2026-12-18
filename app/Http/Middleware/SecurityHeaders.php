<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 安全响应头 + 空闲超时（默认 120 分钟，config('session.idle_timeout')）。
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $idle = (int) config('session.idle_timeout', 120);

        if ($user && $idle > 0) {
            $last = (int) $request->session()->get('last_activity_at', time());

            if (time() - $last > $idle * 60) {
                auth()->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->withErrors(['username' => '会话已超时，请重新登录']);
            }

            $request->session()->put('last_activity_at', time());
        }

        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'same-origin');
        $response->headers->set('Permissions-Policy', 'geolocation=(), microphone=(), camera=()');
        $response->headers->set(
            'Content-Security-Policy',
            "default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline'; frame-ancestors 'self'"
        );

        return $response;
    }
}
