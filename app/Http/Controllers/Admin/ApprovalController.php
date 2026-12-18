<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CourseOffering;
use App\Models\Semester;
use App\Services\Notifier;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** 开课审批流 */
class ApprovalController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', CourseOffering::APPROVAL_SUBMITTED);
        $query = CourseOffering::with(['course', 'teacher', 'semester'])->orderByDesc('id');

        if (in_array($status, [CourseOffering::APPROVAL_DRAFT, CourseOffering::APPROVAL_SUBMITTED, CourseOffering::APPROVAL_APPROVED, CourseOffering::APPROVAL_REJECTED], true)) {
            $query->where('approval_status', $status);
        }

        return view('admin.ops.approvals', [
            'status' => $status,
            'labels' => CourseOffering::APPROVAL_LABELS ?? [
                'draft' => '草稿', 'submitted' => '待审批', 'approved' => '已通过', 'rejected' => '已驳回',
            ],
            'offerings' => $query->paginate(20)->withQueryString(),
            'pendingCount' => CourseOffering::where('approval_status', CourseOffering::APPROVAL_SUBMITTED)->count(),
        ]);
    }

    public function approve(CourseOffering $offering): RedirectResponse
    {
        $offering->update([
            'approval_status' => CourseOffering::APPROVAL_APPROVED,
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'reject_reason' => null,
        ]);

        (new Notifier)->toUser($offering->teacher_id, 'offering.approved', '开课审批通过', $offering->course?->name . ' 已通过教务审批');
        Audit::record('offering.approved', $offering, '开课审批通过：' . $offering->course?->name);

        return back()->with('status', '已通过开课申请');
    }

    public function reject(Request $request, CourseOffering $offering): RedirectResponse
    {
        $data = $request->validate(['reject_reason' => ['required', 'string', 'max:200']]);

        $offering->update([
            'approval_status' => CourseOffering::APPROVAL_REJECTED,
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'reject_reason' => $data['reject_reason'],
        ]);

        (new Notifier)->toUser($offering->teacher_id, 'offering.rejected', '开课审批驳回', $data['reject_reason']);
        Audit::record('offering.rejected', $offering, '开课驳回：' . $offering->course?->name);

        return back()->with('status', '已驳回开课申请');
    }
}
