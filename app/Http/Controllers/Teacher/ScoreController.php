<?php

namespace App\Http\Controllers\Teacher;

use App\Actions\ManageOfferingGrades;
use App\Http\Controllers\Controller;
use App\Http\Requests\ScoreRequest;
use App\Models\Course;
use App\Models\CourseOffering;
use App\Models\Enrollment;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScoreController extends Controller
{
    public function index(Request $request, Course $course): View
    {
        $offering = $this->offeringFor($request, $course);

        $enrollments = $offering->enrollments()
            ->with('student')
            ->orderBy('student_id')
            ->get();

        return view('teacher.scores.index', [
            'course' => $course,
            'offering' => $offering,
            'enrollments' => $enrollments,
            'weights' => $offering->weightConfig(),
            'progress' => $offering->gradeProgress(),
            'notes' => Enrollment::scoreNotes(),
            'attemptTypes' => Enrollment::attemptTypes(),
        ]);
    }

    /** 单行保存（保留旧入口，供既有前端/测试使用） */
    public function update(ScoreRequest $request, Course $course, Enrollment $enrollment): RedirectResponse
    {
        $offering = $this->offeringFor($request, $course);

        abort_unless($enrollment->offering_id === $offering->id, 404);

        if ($enrollment->isLocked()) {
            return back()->with('error', '成绩已发布或学期已归档，不能直接修改，请联系教务撤回');
        }

        $enrollment->applyScores($request->validated(), $request->user());

        $summary = $enrollment->total_score === null
            ? '总评待补全（四项成绩都填好才会计算）'
            : '总评 ' . $enrollment->total_score;

        return back()->with('status', $enrollment->student->name . ' 的成绩已保存，' . $summary);
    }

    /** 整班一次提交：rows[enrollment_id][usual_score] ... */
    public function bulk(Request $request, Course $course): RedirectResponse
    {
        $offering = $this->offeringFor($request, $course);

        if (! $offering->canEnterGrades()) {
            return back()->with('error', '当前阶段（' . $offering->statusLabel() . '）不能录入成绩');
        }

        $rows = $request->input('rows', []);

        if (! is_array($rows) || $rows === []) {
            return back()->with('error', '没有可保存的成绩');
        }

        $enrollments = $offering->activeEnrollments()->with('student')->get()->keyBy('id');
        $saved = 0;
        $skipped = 0;

        foreach ($rows as $id => $scores) {
            $enrollment = $enrollments->get((int) $id);

            if (! $enrollment || $enrollment->isLocked()) {
                $skipped++;
                continue;
            }

            $clean = [];

            foreach (['usual_score', 'midterm_score', 'lab_score', 'final_score'] as $field) {
                $value = $scores[$field] ?? null;
                $clean[$field] = ($value === '' || $value === null) ? null : max(0, min(100, (float) $value));
            }

            $clean['score_note'] = in_array($scores['score_note'] ?? null, array_keys(Enrollment::scoreNotes()), true)
                ? $scores['score_note']
                : null;

            $enrollment->applyScores($clean, $request->user(), $request->filled('reason') ? $request->string('reason')->toString() : null);
            $saved++;
        }

        return back()->with('status', "已保存 {$saved} 名学生的成绩" . ($skipped ? "，{$skipped} 条已锁定跳过" : ''));
    }

    /** 从 Excel 粘贴的 “学号 平时 期中 实验 期末” 批量填分 */
    public function import(Request $request, Course $course): RedirectResponse
    {
        $offering = $this->offeringFor($request, $course);

        if (! $offering->canEnterGrades()) {
            return back()->with('error', '当前阶段不能录入成绩');
        }

        $text = (string) $request->validate(['rows_text' => ['required', 'string', 'max:20000']])['rows_text'];

        $enrollments = $offering->activeEnrollments()->with('student')->get()
            ->keyBy(fn (Enrollment $e) => (string) $e->student?->student_no);

        $saved = 0;
        $errors = [];

        foreach (preg_split('/\r\n|\r|\n/', trim($text)) as $index => $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            $cols = preg_split('/[\s,，\t]+/u', $line);
            $studentNo = $cols[0] ?? '';
            $enrollment = $enrollments->get($studentNo);

            if (! $enrollment) {
                $errors[] = '第 ' . ($index + 1) . " 行：学号 {$studentNo} 不在本班";
                continue;
            }

            if ($enrollment->isLocked()) {
                $errors[] = '第 ' . ($index + 1) . ' 行：' . $studentNo . ' 的成绩已锁定';
                continue;
            }

            $clean = [];
            foreach (['usual_score', 'midterm_score', 'lab_score', 'final_score'] as $i => $field) {
                $value = $cols[$i + 1] ?? null;
                $clean[$field] = ($value === null || $value === '') ? null : max(0, min(100, (float) $value));
            }

            $enrollment->applyScores($clean, $request->user(), '批量导入');
            $saved++;
        }

        $message = "批量导入完成：{$saved} 条";

        if ($errors !== []) {
            $message .= '；' . implode('；', array_slice($errors, 0, 4));
        }

        return back()->with($saved > 0 ? 'status' : 'error', $message);
    }

    public function submit(Request $request, Course $course, ManageOfferingGrades $action): RedirectResponse
    {
        $offering = $this->offeringFor($request, $course);

        try {
            $count = $action->submit($offering, $request->user());
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', "已提交 {$count} 条成绩，等教务发布后学生才能看到");
    }

    /** 取当前学期的开课实例，并校验是本人开的课 */
    private function offeringFor(Request $request, Course $course): CourseOffering
    {
        $offering = $course->currentOffering();

        abort_unless($offering->teacher_id === $request->user()->id, 403, '只能管理自己课程的成绩');

        return $offering;
    }
}
