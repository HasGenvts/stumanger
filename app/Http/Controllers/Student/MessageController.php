<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Message;
use App\Models\MessageSubscription;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** 学生：消息中心 + 订阅设置 */
class MessageController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('student.messages', [
            'messages' => Message::where('user_id', $user->id)->orderByDesc('id')->paginate(25),
            'events' => Message::EVENTS,
            'subs' => MessageSubscription::where('user_id', $user->id)->get()->keyBy('event'),
            'unread' => Message::where('user_id', $user->id)->whereNull('read_at')->count(),
        ]);
    }

    public function read(Request $request, Message $message): RedirectResponse
    {
        abort_unless($message->user_id === $request->user()->id, 403);
        $message->forceFill(['read_at' => now()])->save();

        return back();
    }

    public function subscribe(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'event' => ['required', 'string', 'max:32'],
            'channels' => ['nullable', 'array'],
            'channels.*' => ['in:mail,sms,inapp'],
        ]);

        MessageSubscription::updateOrCreate(
            ['user_id' => $request->user()->id, 'event' => $data['event']],
            ['channels_json' => $data['channels'] ?? []],
        );

        return back()->with('status', '订阅设置已保存');
    }

    public function readAll(Request $request): RedirectResponse
    {
        Message::where('user_id', $request->user()->id)->whereNull('read_at')->update(['read_at' => now()]);

        return back()->with('status', '已全部标记为已读');
    }
}
