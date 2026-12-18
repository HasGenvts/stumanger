<?php

namespace App\Http\Controllers;

use App\Models\Semester;
use App\Services\TimetableService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** 课表：学生看自己选的课，教师看自己开的课 */
class TimetableController extends Controller
{
    public function index(Request $request, TimetableService $service): View
    {
        $semester = Semester::current();
        $data = $service->forUser($request->user(), $semester);

        return view('timetable.index', [
            'semester' => $semester,
            'cells' => $data['cells'],
            'offerings' => $data['offerings'],
            'days' => $service->days(),
            'periods' => TimetableService::PERIODS,
        ]);
    }

    public function ics(Request $request, TimetableService $service): Response
    {
        $semester = Semester::current();
        $content = $service->ics($request->user(), $semester);

        return response($content, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="timetable-' . $semester->id . '.ics"',
        ]);
    }
}
