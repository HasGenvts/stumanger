<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CourseOffering;
use App\Models\Room;
use App\Models\Semester;
use App\Services\WorkloadService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** 教学工作量核算 */
class WorkloadController extends Controller
{
    public function index(Request $request, WorkloadService $service): View
    {
        $semesters = Semester::orderByDesc('id')->get();
        $semester = $request->filled('semester_id')
            ? $semesters->firstWhere('id', $request->integer('semester_id')) ?? Semester::current()
            : Semester::current();

        return view('admin.ops.workload', [
            'semesters' => $semesters,
            'semester' => $semester,
            'rows' => $service->forSemester($semester),
            'totals' => [
                'offerings' => CourseOffering::where('semester_id', $semester->id)->count(),
                'hours' => round(collect($service->forSemester($semester))->sum('weighted_hours'), 1),
                'students' => $service->studentCount($semester),
                'rooms' => Room::count(),
            ],
        ]);
    }
}
