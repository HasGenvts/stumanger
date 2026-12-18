<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChangeRequest;
use App\Models\CourseOffering;
use App\Services\Notifier;
use App\Services\SchedulingService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** 调课 / 停课审批 */
class ChangeRequestController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'pending');

        $query = ChangeRequest::with(['offering.course', 'offering.teacher', 'requester'])->orderByDesc('id');

        if (array_key_exists($status, ChangeRequest::STATUSES)) {
            $query->where('status', $status);
        }

        return view('admin.ops.changes', [
            'status' => $status,
            'statuses' => ChangeRequest::STATUSES,
            'requests' => $query->paginate(20)->withQueryString(),
            'pendingCount' => ChangeRequest::where('status', 'pending')->count(),
        ]);
    }

    public function approve(ChangeRequest $changeRequest, SchedulingService $scheduling): RedirectResponse
    {
        $changeRequest->update([
            'status' => 'approved',
            'approved_by' => auth()->id(),
            'decided_at' => now(),
        ]);

        $scheduling->applyChange($changeRequest->load('offering'));
        (new Notifier)->toUser($changeRequest->requested_by, 'change.approved', '调课申请已通过',
            '「' . $changeRequest->offering?->course?->name . '」排课已调整为 ' . ($changeRequest->to_schedule ?: '停课'));
        Audit::record('change.approved', $changeRequest, '调课通过：' . $changeRequest->offering?->course?->name);

        return back()->with('status', '已通过，排课已同步更新');
    }

    public function reject(Request $request, ChangeRequest $changeRequest): RedirectResponse
    {
        $changeRequest->update([
            'status' => 'rejected',
            'approved_by' => auth()->id(),
            'decided_at' => now(),
        ]);

        (new Notifier)->toUser($changeRequest->requested_by, 'change.rejected', '调课申请被驳回',
            '「' . $changeRequest->offering?->course?->name . '」的调课申请未通过');
        Audit::record('change.rejected', $changeRequest, '调课驳回：' . $changeRequest->offering?->course?->name);

        return back()->with('status', '已驳回');
    }
}
