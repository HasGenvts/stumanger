<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Semester;
use App\Models\StudentStatusLog;
use App\Services\Notifier;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** 学生：学籍异动申请 */
class StatusController extends Controller
{
    public function index(Request $request): View
    {
        return view('student.status', [
            'types' => StudentStatusLog::TYPES,
            'semester' => Semester::current(),
            'logs' => StudentStatusLog::where('user_id', $request->user()->id)->with('semester')->orderByDesc('id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:' . implode(',', array_keys(StudentStatusLog::TYPES))],
            'reason' => ['required', 'string', 'max:300'],
        ]);

        $pending = StudentStatusLog::where('user_id', $request->user()->id)->where('status', 'pending')->exists();

        if ($pending) {
            return back()->with('error', '你已有一条待审批的异动申请，请等待处理');
        }

        $log = StudentStatusLog::create([
            'user_id' => $request->user()->id,
            'type' => $data['type'],
            'effective_semester_id' => Semester::current()?->id,
            'reason' => $data['reason'],
            'status' => 'pending',
            'requested_by' => $request->user()->id,
        ]);

        (new Notifier)->toUser($request->user()->id, 'status.submitted', '学籍异动申请已提交',
            '「' . $log->typeLabel() . '」申请已提交，等待教务审批');
        Audit::record('status.requested', $log, '提交学籍异动：' . $log->typeLabel(), [], $request->user());

        return back()->with('status', '申请已提交，等待教务审批');
    }
}
