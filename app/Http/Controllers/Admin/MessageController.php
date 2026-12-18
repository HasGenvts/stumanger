<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Message;
use App\Models\MessageSubscription;
use App\Models\Role;
use App\Models\User;
use App\Services\Notifier;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** 消息中心：群发 + 订阅配置 */
class MessageController extends Controller
{
    public function index(): View
    {
        return view('admin.ops.messages', [
            'events' => Message::EVENTS,
            'messages' => Message::with('user')->orderByDesc('id')->paginate(25),
            'stats' => [
                'total' => Message::count(),
                'unread' => Message::whereNull('read_at')->count(),
                'subs' => MessageSubscription::count(),
            ],
            'roleCounts' => Role::withCount('users')->get(),
        ]);
    }

    public function send(Request $request, Notifier $notifier): RedirectResponse
    {
        $data = $request->validate([
            'audience' => ['required', 'in:all,role,user'],
            'role' => ['nullable', 'required_if:audience,role', 'string'],
            'user_ids' => ['nullable', 'required_if:audience,user', 'string'],
            'title' => ['required', 'string', 'max:120'],
            'body' => ['nullable', 'string', 'max:1000'],
        ]);

        $recipients = match ($data['audience']) {
            'all' => User::all(),
            'role' => User::whereHas('role', fn ($q) => $q->where('slug', $data['role']))->get(),
            'user' => User::whereIn('id', array_filter(array_map('intval', explode(',', $data['user_ids']))))->get(),
        };

        $sent = 0;
        foreach ($recipients as $user) {
            $sent += $notifier->send($user, 'manual', $data['title'], $data['body'] ?? null);
        }

        Audit::record('message.broadcast', null, '群发消息：' . $data['title'], ['recipients' => $recipients->count()]);

        return back()->with('status', "已发送给 {$recipients->count()} 人（含多渠道共 {$sent} 条记录）");
    }
}
