<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

/** 健康检查：给部署和监控用，不需要登录 */
class HealthController extends Controller
{
    public function __invoke(): \Illuminate\Http\JsonResponse
    {
        $checks = [
            'app' => true,
            'database' => false,
            'storage' => is_writable(storage_path('framework')),
            'php' => PHP_VERSION,
        ];

        try {
            DB::select('select 1');
            $checks['database'] = true;
        } catch (\Throwable $e) {
            report($e);
        }

        $ok = $checks['app'] && $checks['database'] && $checks['storage'];

        return response()->json([
            'status' => $ok ? 'ok' : 'degraded',
            'checks' => $checks,
            'time' => now()->toIso8601String(),
        ], $ok ? 200 : 503);
    }
}
