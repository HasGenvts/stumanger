<?php

namespace App\Services;

use App\Models\AcademicWarning;
use App\Models\Message;
use App\Models\MessageSubscription;
use App\Models\User;
use App\Support\Audit;

/**
 * 消息中心：站内信必发，邮件/短信按用户订阅记录一条 channel 行（真实网关接这里）。
 */
class Notifier
{
    public function send(?User $user, string $event, string $title, ?string $body = null, array $extra = []): int
    {
        if (! $user) {
            return 0;
        }

        $channels = MessageSubscription::channelsFor($user->id, $event);
        $channels = array_unique(array_merge(['inapp'], $channels));
        $sent = 0;

        foreach ($channels as $channel) {
            if (! in_array($channel, ['inapp', 'mail', 'sms'], true)) {
                continue;
            }

            Message::create([
                'user_id' => $user->id,
                'event' => $event,
                'channel' => $channel,
                'title' => $title,
                'body' => $body,
                'sent_at' => now(),
            ]);
            $sent++;
        }

        Audit::record('message.sent', $user, '发送消息：' . $title, ['event' => $event, 'channels' => $channels] + $extra);

        return $sent;
    }

    /** 按用户 ID 发（调用方往往只有外键） */
    public function toUser(?int $userId, string $event, string $title, ?string $body = null, array $extra = []): int
    {
        return $this->send($userId ? User::find($userId) : null, $event, $title, $body, $extra);
    }

    /** 学业预警产生时同时落一条预警通知 */
    public function warning(AcademicWarning $warning): void
    {
        $this->send($warning->user, 'warning.created', '学业预警：' . $warning->typeLabel(), $warning->message);
    }
}
