<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CourseOffering;
use App\Models\EnrollmentRound;
use App\Models\Semester;
use App\Models\Waitlist;
use App\Services\EnrollmentService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** 选课轮次、抽签、候补队列 */
class RoundController extends Controller
{
    public function index(Request $request): View
    {
        $semesters = Semester::orderByDesc('id')->get();
        $semester = $request->filled('semester_id')
            ? $semesters->firstWhere('id', $request->integer('semester_id')) ?? Semester::current()
            : Semester::current();

        return view('admin.ops.rounds', [
            'semesters' => $semesters,
            'semester' => $semester,
            'rounds' => EnrollmentRound::where('semester_id', $semester->id)->orderBy('starts_at')->get(),
            'phases' => EnrollmentRound::PHASES,
            'offerings' => CourseOffering::where('semester_id', $semester->id)->with('course')->get(),
            'waiting' => Waitlist::where('status', Waitlist::STATUS_WAITING)
                ->whereHas('offering', fn ($q) => $q->where('semester_id', $semester->id))
                ->with(['offering.course', 'student'])
                ->orderBy('id')
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'semester_id' => ['required', 'exists:semesters,id'],
            'name' => ['required', 'string', 'max:40'],
            'phase' => ['required', 'in:' . implode(',', array_keys(EnrollmentRound::PHASES))],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'credit_cap' => ['required', 'numeric', 'between:1,60'],
            'allows_lottery' => ['nullable', 'boolean'],
        ]);

        $round = EnrollmentRound::create([
            'semester_id' => $data['semester_id'],
            'name' => $data['name'],
            'phase' => $data['phase'],
            'starts_at' => $data['starts_at'],
            'ends_at' => $data['ends_at'],
            'credit_cap' => $data['credit_cap'],
            'allows_lottery' => (bool) ($data['allows_lottery'] ?? false),
            'is_active' => true,
        ]);

        Audit::record('round.created', $round, '新建选课轮次：' . $round->name);

        return back()->with('status', '轮次已创建');
    }

    public function toggle(EnrollmentRound $round): RedirectResponse
    {
        $round->update(['is_active' => ! $round->is_active]);
        Audit::record('round.toggle', $round, ($round->is_active ? '开启' : '关闭') . '轮次：' . $round->name);

        return back()->with('status', '轮次状态已更新');
    }

    public function lottery(EnrollmentRound $round, EnrollmentService $service): RedirectResponse
    {
        try {
            $result = $service->runLottery($round);
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', "抽签完成：参与 {$result['drawn']} 人，中签 {$result['admitted']} 人，落选转候补 {$result['waitlisted']} 人");
    }

    public function promote(Waitlist $waitlist, EnrollmentService $service): RedirectResponse
    {
        $ok = $service->promoteNext($waitlist->offering);

        return back()->with('status', $ok ? '已递补一名候补学生' : '没有可递补的候补记录');
    }

    public function cancel(Waitlist $waitlist): RedirectResponse
    {
        $waitlist->update(['status' => Waitlist::STATUS_CANCELLED]);
        Audit::record('waitlist.cancel', $waitlist, '取消候补：' . $waitlist->student?->name);

        return back()->with('status', '候补已取消');
    }
}
