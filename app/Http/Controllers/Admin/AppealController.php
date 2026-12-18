<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GradeAppeal;
use App\Models\ScoreRequest;
use App\Services\Notifier;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** 成绩复核与缓考/免修 */
class AppealController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->query('tab', 'appeals');

        return view('admin.ops.appeals', [
            'tab' => $tab,
            'appeals' => GradeAppeal::with(['student', 'enrollment.course'])->orderByDesc('id')->paginate(15, ['*'], 'appeal_page')->withQueryString(),
            'requests' => ScoreRequest::with(['enrollment.course', 'enrollment.student'])->orderByDesc('id')->paginate(15, ['*'], 'request_page')->withQueryString(),
            'statuses' => GradeAppeal::STATUSES,
            'types' => ScoreRequest::TYPES,
            'pendingAppeals' => GradeAppeal::where('status', 'pending')->count(),
            'pendingRequests' => ScoreRequest::where('status', 'pending')->count(),
        ]);
    }

    public function resolveAppeal(Request $request, GradeAppeal $appeal): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'admin_note' => ['nullable', 'string', 'max:300'],
        ]);

        $appeal->update([
            'status' => $data['decision'],
            'admin_note' => $data['admin_note'] ?? null,
            'decided_by' => auth()->id(),
            'decided_at' => now(),
        ]);

        (new Notifier)->toUser($appeal->student_id, 'appeal.' . $data['decision'], '成绩复核结果',
            '「' . $appeal->enrollment?->course?->name . '」复核' . ($data['decision'] === 'approved' ? '通过，成绩将按复核结果更正' : '未通过'));
        Audit::record('appeal.resolved', $appeal, '成绩复核处理：' . $appeal->enrollment?->course?->name);

        return back()->with('status', '复核已处理');
    }

    public function resolveRequest(Request $request, ScoreRequest $scoreRequest): RedirectResponse
    {
        $data = $request->validate(['decision' => ['required', 'in:approved,rejected']]);

        $scoreRequest->update([
            'status' => $data['decision'],
            'decided_by' => auth()->id(),
            'decided_at' => now(),
        ]);

        // 缓考通过：成绩单标注 deferred；免修通过：直接按免修通过记入
        if ($data['decision'] === 'approved') {
            $enrollment = $scoreRequest->enrollment;
            if ($scoreRequest->type === 'deferred') {
                $enrollment->forceFill(['score_note' => 'deferred'])->save();
            } else {
                $enrollment->forceFill(['score_note' => 'exempt', 'total_score' => $enrollment->total_score ?? 80])->save();
                if ($enrollment->score_status === \App\Models\Enrollment::SCORE_DRAFT) {
                    $enrollment->applyScores(['total_score' => 80])
                        ->forceFill(['score_status' => \App\Models\Enrollment::SCORE_PUBLISHED, 'published_at' => now()])
                        ->save();
                }
            }
        }

        (new Notifier)->toUser($scoreRequest->enrollment?->student_id, 'request.' . $data['decision'],
            $scoreRequest->typeLabel() . '申请结果',
            '「' . $scoreRequest->enrollment?->course?->name . '」' . $scoreRequest->typeLabel()
            . ($data['decision'] === 'approved' ? '已批准' : '未通过'));
        Audit::record('score_request.resolved', $scoreRequest, $scoreRequest->typeLabel() . '处理：' . $scoreRequest->enrollment?->course?->name);

        return back()->with('status', $scoreRequest->typeLabel() . '申请已处理');
    }
}
