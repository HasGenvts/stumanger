<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CourseOffering;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OfferingController extends Controller
{
    public function edit(CourseOffering $offering): View
    {
        $offering->load(['course', 'semester', 'teacher', 'weights']);

        return view('admin.offerings.edit', [
            'offering' => $offering,
            'teachers' => User::whereHas('role', fn ($q) => $q->where('slug', 'teacher'))->orderBy('name')->get(),
            'weights' => $offering->weightConfig(),
        ]);
    }

    public function update(Request $request, CourseOffering $offering): RedirectResponse
    {
        if ($offering->semester->isArchived()) {
            return back()->with('error', '学期已归档，开课信息不能再改');
        }

        $data = $request->validate([
            'teacher_id' => ['nullable', 'integer', 'exists:users,id'],
            'capacity' => ['nullable', 'integer', 'between:1,500'],
            'schedule' => ['nullable', 'string', 'max:64'],
            'enroll_start' => ['nullable', 'date'],
            'enroll_end' => ['nullable', 'date', 'after_or_equal:enroll_start'],
            'withdraw_end' => ['nullable', 'date', 'after_or_equal:enroll_start'],
            'status' => ['required', 'in:draft,published,closed,grading,graded'],
        ], [], [
            'capacity' => '容量',
            'schedule' => '上课时间',
            'status' => '开课状态',
        ]);

        $offering->update($data);

        // 课程主数据上的教师跟着走，保持两处一致
        if (array_key_exists('teacher_id', $data)) {
            $offering->course->update(['teacher_id' => $data['teacher_id']]);
        }

        Audit::record('offering.updated', $offering, '调整开课：' . $offering->course->name, [
            'status' => $data['status'],
        ]);

        return redirect()->route('admin.semesters.index', ['semester_id' => $offering->semester_id])
            ->with('status', '「' . $offering->course->name . '」的开课设置已更新');
    }

    /** 一键开放 / 关闭选课 */
    public function toggleEnrollment(CourseOffering $offering): RedirectResponse
    {
        if ($offering->semester->isArchived()) {
            return back()->with('error', '学期已归档，不能再改选课状态');
        }

        $offering->update([
            'status' => $offering->status === CourseOffering::STATUS_PUBLISHED
                ? CourseOffering::STATUS_CLOSED
                : CourseOffering::STATUS_PUBLISHED,
        ]);

        Audit::record('offering.updated', $offering, '切换选课状态：' . $offering->course->name . ' → ' . $offering->statusLabel());

        return back()->with('status', '「' . $offering->course->name . '」现在是「' . $offering->statusLabel() . '」');
    }
}
