<?php

namespace App\Http\Controllers;

use App\Models\CourseOffering;
use App\Models\User;
use App\Services\ExportService;
use App\Services\PdfService;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class ExportController extends Controller
{
    public function scores(Request $request, CourseOffering $offering, ExportService $export): BinaryFileResponse
    {
        $this->authorizeOffering($request, $offering);

        $path = $export->scores($offering);
        Audit::record('export.scores', $offering, '导出成绩册：' . $offering->course->name);

        return response()->download($path, $export->downloadName($offering->course->name . '-成绩册', 'xlsx'))
            ->deleteFileAfterSend(true);
    }

    public function roster(Request $request, CourseOffering $offering, ExportService $export): BinaryFileResponse
    {
        $this->authorizeOffering($request, $offering);

        $path = $export->roster($offering);
        Audit::record('export.roster', $offering, '导出名单：' . $offering->course->name);

        return response()->download($path, $export->downloadName($offering->course->name . '-名单', 'xlsx'))
            ->deleteFileAfterSend(true);
    }

    /** 学生成绩单 PDF：学生看自己，管理员看任何人 */
    public function transcript(Request $request, User $user, PdfService $pdf): Response
    {
        $viewer = $request->user();

        abort_unless($viewer->id === $user->id || $viewer->hasPermission('export.all'), 403);

        $enrollments = $user->enrollments()
            ->where('score_status', 'published')
            ->with(['course', 'offering.semester'])
            ->get();

        $html = view('exports.transcript', [
            'student' => $user,
            'enrollments' => $enrollments->sortBy(fn ($e) => [$e->offering?->semester_id, $e->course?->name]),
            'generatedAt' => now(),
        ])->render();

        $path = $pdf->fromHtml($html);
        Audit::record('export.transcript', $user, '导出成绩单：' . $user->name);

        return response()->download($path, $user->name . '-成绩单.pdf')->deleteFileAfterSend(true);
    }

    private function authorizeOffering(Request $request, CourseOffering $offering): void
    {
        $user = $request->user();

        $allowed = $user->hasPermission('export.all')
            || ($offering->teacher_id === $user->id && ($user->isTeacher() || $user->hasPermission('export.own')));

        abort_unless($allowed, 403, '只能导出自己课程的名单');
    }
}
