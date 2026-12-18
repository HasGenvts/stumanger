<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 轻量 API 鉴权：请求头 X-Api-Token（或 Bearer），按 token 的 abilities 放行。
 */
class EnsureApiToken
{
    public function handle(Request $request, Closure $next, string $ability = '*'): Response
    {
        $plain = $request->header('X-Api-Token') ?: $request->bearerToken();

        if (! $plain) {
            return response()->json(['message' => '缺少 API Token'], 401);
        }

        $token = ApiToken::where('token_hash', ApiToken::hashToken($plain))->with('user')->first();

        if (! $token || ($token->expires_at && $token->expires_at->isPast())) {
            return response()->json(['message' => 'Token 无效或已过期'], 401);
        }

        if ($ability !== '*' && ! $token->can($ability)) {
            return response()->json(['message' => 'Token 无权访问该接口'], 403);
        }

        $token->forceFill(['last_used_at' => now()])->save();
        auth()->setUser($token->user);
        // 绑定到当前请求，控制器里 $request->user() 才拿得到
        $request->setUserResolver(fn () => $token->user);
        $request->attributes->set('api_token', $token);

        return $next($request);
    }
}
