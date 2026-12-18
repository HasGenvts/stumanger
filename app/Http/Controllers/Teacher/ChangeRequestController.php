<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\ChangeRequest;
use App\Models\CourseOffering;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** 教师：调课 / 停课申请 */
class ChangeRequestController extends Controller
{
    public function index(Request $request): View
    {
        $teacher = $request->user();

        return view('teacher.changes', [
            'offerings' => CourseOffering::where('teacher_id', $teacher->id)
                ->whereHas('semester', fn ($q) => $q->where('status', '!=', 'archived'))
                ->with('course')
                ->get(),
            'requests' => ChangeRequest::where('requested_by', $teacher->id)->with('offering.course')->orderByDesc('id')->get(),
            'statuses' => ChangeRequest::STATUSES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'offering_id' => ['required', 'integer'],
            'type' => ['required', 'in:change,cancel'],
            'to_schedule' => ['nullable', 'required_if:type,change', 'string', 'max:64'],
            'reason' => ['required', 'string', 'max:300'],
        ]);

        $offering = CourseOffering::where('id', $data['offering_id'])
            ->where('teacher_id', $request->user()->id)
            ->firstOrFail();

        $change = ChangeRequest::create([
            'offering_id' => $offering->id,
            'type' => $data['type'],
            'from_schedule' => $offering->schedule,
            'to_schedule' => $data['to_schedule'] ?? null,
            'reason' => $data['reason'],
            'status' => 'pending',
            'requested_by' => $request->user()->id,
        ]);

        Audit::record('change.requested', $change, '提交调课申请：' . $offering->course?->name, [], $request->user());

        return back()->with('status', '申请已提交，等待教务审批');
    }
}
