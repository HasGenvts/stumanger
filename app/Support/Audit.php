<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * 审计日志统一入口：谁、在什么时候、对什么、做了什么。
 */
class Audit
{
    public static function record(string $action, ?Model $target = null, ?string $description = null, array $meta = [], ?User $user = null): void
    {
        try {
            $request = request();
            $prev = AuditLog::orderByDesc('id')->value('hash');

            $payload = [
                'user_id' => ($user ?? auth()->user())?->id,
                'action' => $action,
                'target_type' => $target ? class_basename($target) : null,
                'target_id' => $target?->getKey(),
                'description' => $description,
                'ip' => $request?->ip(),
                'meta' => $meta ?: null,
            ];

            // 哈希链：每条日志把上一条的 hash 串进来，事后删改会断链
            $payload['prev_hash'] = $prev;
            $payload['hash'] = hash('sha256', json_encode($payload, JSON_UNESCAPED_UNICODE) . '|' . $prev);

            AuditLog::create($payload);
        } catch (\Throwable $e) {
            // 审计失败不能阻断业务
            report($e);
        }
    }
}
