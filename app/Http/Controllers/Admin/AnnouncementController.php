<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(): View
    {
        return view('admin.announcements.index', [
            'announcements' => Announcement::with('author')->withCount('reads')->latest('id')->paginate(15),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'body' => ['required', 'string', 'max:2000'],
            'audience' => ['required', 'in:all,student,teacher'],
            'is_pinned' => ['nullable', 'boolean'],
        ], [], [
            'title' => '标题',
            'body' => '内容',
            'audience' => '接收对象',
        ]);

        $announcement = Announcement::create($data + [
            'is_pinned' => $request->boolean('is_pinned'),
            'created_by' => $request->user()->id,
            'published_at' => now(),
        ]);

        Audit::record('announcement.created', $announcement, '发布公告：' . $announcement->title);

        return back()->with('status', '公告「' . $announcement->title . '」已发布');
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        $title = $announcement->title;
        $announcement->delete();

        Audit::record('announcement.deleted', $announcement, '删除公告：' . $title);

        return back()->with('status', '公告「' . $title . '」已删除');
    }
}
