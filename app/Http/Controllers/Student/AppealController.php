<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\GradeAppeal;
use App\Models\ScoreRequest;
use App\Services\Notifier;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** 学生：成绩复核 + 缓考/免修 */
class AppealController extends Controller
{
    public function index(Request $request): View
    {
        $enrollments = $request->user()->enrollments()
            ->whereIn('score_status', [Enrollment::SCORE_PUBLISHED, Enrollment::SCORE_SUBMITTED])
            ->with(['course', 'offering.semester'])
            ->get();

        return view('student.appeals', [
            'enrollments' => $enrollments,
            'appeals' => GradeAppeal::where('student_id', $request->user()->id)->with('enrollment.course')->orderByDesc('id')->get(),
            'requests' => ScoreRequest::whereHas('enrollment', fn ($q) => $q->where('student_id', $request->user()->id))
                ->with('enrollment.course')->orderByDesc('id')->get(),
            'statuses' => GradeAppeal::STATUSES,
            'types' => ScoreRequest::TYPES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'enrollment_id' => ['required', 'integer'],
            'reason' => ['required', 'string', 'max:400'],
        ]);

        $enrollment = Enrollment::where('id', $data['enrollment_id'])
            ->where('student_id', $request->user()->id)
            ->where('score_status', Enrollment::SCORE_PUBLISHED)
            ->firstOrFail();

        if (GradeAppeal::where('enrollment_id', $enrollment->id)->where('status', 'pending')->exists()) {
            return back()->with('error', '这门课已有待处理的复核申请');
        }

        $appeal = GradeAppeal::create([
            'enrollment_id' => $enrollment->id,
            'student_id' => $request->user()->id,
            'reason' => $data['reason'],
            'status' => 'pending',
        ]);

        (new Notifier)->toUser($enrollment->teacher_id ?? null, 'appeal.submitted', '收到成绩复核申请',
            $request->user()->name . ' 对「' . $enrollment->course?->name . '」提出复核');
        Audit::record('appeal.submitted', $appeal, '提交成绩复核：' . $enrollment->course?->name, [], $request->user());

        return back()->with('status', '复核申请已提交，教务会联系任课教师核对');
    }

    public function storeRequest(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'enrollment_id' => ['required', 'integer'],
            'type' => ['required', 'in:' . implode(',', array_keys(ScoreRequest::TYPES))],
            'reason' => ['required', 'string', 'max:400'],
        ]);

        $enrollment = Enrollment::where('id', $data['enrollment_id'])
            ->where('student_id', $request->user()->id)
            ->firstOrFail();

        $scoreRequest = ScoreRequest::create([
            'enrollment_id' => $enrollment->id,
            'type' => $data['type'],
            'reason' => $data['reason'],
            'status' => 'pending',
        ]);

        Audit::record('score_request.submitted', $scoreRequest, '提交' . $scoreRequest->typeLabel() . '申请：' . $enrollment->course?->name, [], $request->user());

        return back()->with('status', $scoreRequest->typeLabel() . '申请已提交');
    }
}
