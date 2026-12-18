<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StudentStatusLog;
use App\Models\User;
use App\Services\Notifier;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** 学籍异动审核 */
class StudentStatusController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'pending');
        $query = StudentStatusLog::with(['user.major', 'semester'])->orderByDesc('id');

        if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $query->where('status', $status);
        }

        return view('admin.ops.status', [
            'status' => $status,
            'types' => StudentStatusLog::TYPES,
            'logs' => $query->paginate(20)->withQueryString(),
            'pendingCount' => StudentStatusLog::where('status', 'pending')->count(),
            'statusCounts' => User::whereHas('role', fn ($q) => $q->where('slug', 'student'))
                ->selectRaw('enrollment_status, count(*) as c')
                ->groupBy('enrollment_status')
                ->pluck('c', 'enrollment_status'),
        ]);
    }

    public function approve(StudentStatusLog $log): RedirectResponse
    {
        $target = StudentStatusLog::TARGET_STATUS[$log->type] ?? null;

        $log->update(['status' => 'approved', 'approved_by' => auth()->id(), 'decided_at' => now()]);

        if ($target) {
            $log->user->forceFill(['enrollment_status' => $target])->save();
        }

        (new Notifier)->toUser($log->user_id, 'status.approved', '学籍异动已生效',
            '您的「' . $log->typeLabel() . '」申请已通过审批');
        Audit::record('status.approved', $log, '学籍异动通过：' . $log->user?->name . ' / ' . $log->typeLabel());

        return back()->with('status', '已通过，学籍状态已同步');
    }

    public function reject(StudentStatusLog $log): RedirectResponse
    {
        $log->update(['status' => 'rejected', 'approved_by' => auth()->id(), 'decided_at' => now()]);

        (new Notifier)->toUser($log->user_id, 'status.rejected', '学籍异动被驳回',
            '您的「' . $log->typeLabel() . '」申请未通过，请联系学院教务办');
        Audit::record('status.rejected', $log, '学籍异动驳回：' . $log->user?->name);

        return back()->with('status', '已驳回');
    }
}
