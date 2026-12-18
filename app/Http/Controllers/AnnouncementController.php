<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\AnnouncementRead;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $announcements = Announcement::visibleTo($user)
            ->whereNotNull('published_at')
            ->with(['author', 'reads' => fn ($q) => $q->where('user_id', $user->id)])
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_at')
            ->paginate(10);

        return view('announcements.index', compact('announcements'));
    }

    public function read(Request $request, Announcement $announcement): RedirectResponse
    {
        AnnouncementRead::firstOrCreate(
            ['announcement_id' => $announcement->id, 'user_id' => $request->user()->id],
            ['read_at' => now()],
        );

        return back()->with('status', '已标记为已读');
    }
}
