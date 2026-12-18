<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CourseOffering;
use App\Models\Room;
use App\Models\Semester;
use App\Services\SchedulingService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** 教室与排课冲突 */
class RoomController extends Controller
{
    public function index(Request $request, SchedulingService $scheduling): View
    {
        $semesters = Semester::orderByDesc('id')->get();
        $semester = $request->filled('semester_id')
            ? $semesters->firstWhere('id', $request->integer('semester_id')) ?? Semester::current()
            : Semester::current();

        $offerings = CourseOffering::where('semester_id', $semester->id)
            ->with(['course', 'teacher', 'room'])
            ->get();

        // 逐条开课实例做三重冲突检查（教室/教师/班级），只提示不自动排
        $conflicts = [];
        foreach ($offerings as $offering) {
            $issues = $scheduling->conflicts($offering);
            if ($issues !== []) {
                $conflicts[$offering->id] = $issues;
            }
        }

        return view('admin.ops.rooms', [
            'semesters' => $semesters,
            'semester' => $semester,
            'rooms' => Room::orderBy('building')->orderBy('name')->get(),
            'offerings' => $offerings,
            'conflicts' => $conflicts,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:40'],
            'building' => ['nullable', 'string', 'max:40'],
            'capacity' => ['required', 'integer', 'between:1,1000'],
        ]);

        $room = Room::create($data);
        Audit::record('room.created', $room, '新增教室：' . $room->label());

        return back()->with('status', '教室已新增');
    }

    public function update(Request $request, Room $room): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:40'],
            'building' => ['nullable', 'string', 'max:40'],
            'capacity' => ['required', 'integer', 'between:1,1000'],
        ]);

        $room->update($data);
        Audit::record('room.updated', $room, '调整教室：' . $room->label());

        return back()->with('status', '教室已更新');
    }

    public function destroy(Room $room): RedirectResponse
    {
        Audit::record('room.deleted', $room, '删除教室：' . $room->label());
        $room->delete();

        return back()->with('status', '教室已删除');
    }
}
