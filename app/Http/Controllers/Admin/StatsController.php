<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Semester;
use App\Services\StatsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class StatsController extends Controller
{
    public function index(Request $request, StatsService $stats): View
    {
        $semesters = Semester::orderByDesc('id')->get();
        $semester = $request->filled('semester_id')
            ? $semesters->firstWhere('id', $request->integer('semester_id')) ?? Semester::current()
            : Semester::current();

        return view('admin.stats.index', [
            'semesters' => $semesters,
            'semester' => $semester,
            'data' => $stats->dashboard($semester),
        ]);
    }
}
