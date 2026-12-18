<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\Semester;
use App\Models\User;
use App\Services\GraduationService;
use App\Services\TimetableService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** 只读 API：给小程序、自助打印终端、第三方系统用 */
class ApiController extends Controller
{
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'data' => [
                'name' => $user->name,
                'username' => $user->username,
                'role' => $user->role?->slug,
                'student_no' => $user->student_no,
                'major' => $user->major?->name,
                'grade_year' => $user->grade_year,
                'status' => $user->enrollmentStatusLabel(),
            ],
        ]);
    }

    public function semester(): JsonResponse
    {
        $semester = Semester::current();

        return response()->json(['data' => [
            'id' => $semester->id,
            'name' => $semester->name,
            'starts_on' => $semester->starts_on?->toDateString(),
            'ends_on' => $semester->ends_on?->toDateString(),
            'status' => $semester->status,
        ]]);
    }

    public function courses(Request $request): JsonResponse
    {
        $user = $request->user();
        $semester = Semester::current();

        $offerings = $user->enrollments()->active()
            ->whereHas('offering', fn ($q) => $q->where('semester_id', $semester->id))
            ->with(['offering.course', 'offering.teacher', 'offering.room'])
            ->get()
            ->map(fn (Enrollment $e) => [
                'course' => $e->course?->name,
                'credit' => $e->course?->credit,
                'teacher' => $e->offering?->teacher?->name,
                'schedule' => $e->offering?->schedule,
                'room' => $e->offering?->room?->label(),
                'score_status' => $e->score_status,
            ]);

        return response()->json(['data' => $offerings]);
    }

    public function scores(Request $request): JsonResponse
    {
        return $this->scoresPayload($request->user());
    }

    public function studentScores(string $studentNo): JsonResponse
    {
        $student = User::where('student_no', $studentNo)->firstOrFail();

        return $this->scoresPayload($student);
    }

    private function scoresPayload(User $student): JsonResponse
    {
        $rows = $student->enrollments()
            ->where('score_status', Enrollment::SCORE_PUBLISHED)
            ->with(['course', 'offering.semester'])
            ->get()
            ->map(fn (Enrollment $e) => [
                'semester' => $e->offering?->semester?->name,
                'course' => $e->course?->name,
                'credit' => $e->course?->credit,
                'total_score' => $e->total_score,
                'point' => $e->total_score === null ? null : \App\Support\GradePoint::point((float) $e->total_score),
                'note' => $e->score_note,
            ]);

        $progress = null;
        if ($student->isStudent()) {
            $data = (new GraduationService)->progress($student);
            $progress = ['gpa' => $data['gpa'], 'earned' => $data['total_earned'], 'required' => $data['total_required']];
        }

        return response()->json(['data' => ['student' => $student->name, 'scores' => $rows, 'progress' => $progress]]);
    }

    public function timetable(Request $request, TimetableService $timetable): JsonResponse
    {
        $data = $timetable->forUser($request->user(), Semester::current());
        $cells = [];

        foreach ($data['cells'] as $day => $periods) {
            foreach ($periods as $period => $items) {
                foreach ($items as $item) {
                    $cells[] = ['day' => $day, 'period' => $period] + $item;
                }
            }
        }

        return response()->json(['data' => ['semester' => $data['semester']->name, 'cells' => $cells]]);
    }

    public function graduation(Request $request): JsonResponse
    {
        $data = (new GraduationService)->progress($request->user());

        unset($data['program']);

        return response()->json(['data' => $data]);
    }
}
