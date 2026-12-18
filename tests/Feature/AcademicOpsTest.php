<?php

namespace Tests\Feature;

use App\Models\AcademicWarning;
use App\Models\ApiToken;
use App\Models\AuditLog;
use App\Models\ChangeRequest;
use App\Models\Course;
use App\Models\CourseOffering;
use App\Models\CoursePrerequisite;
use App\Models\Enrollment;
use App\Models\EnrollmentRound;
use App\Models\EvaluationWindow;
use App\Models\ExamSchedule;
use App\Models\GpaRule;
use App\Models\GradeAppeal;
use App\Models\Major;
use App\Models\Program;
use App\Models\ProgramRule;
use App\Models\Room;
use App\Models\School;
use App\Models\Department;
use App\Models\Semester;
use App\Models\User;
use App\Models\Waitlist;
use App\Services\EnrollmentService;
use App\Services\GraduationService;
use App\Services\WarningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** 第 5 批：25 项教学运营能力的关键规则 */
class AcademicOpsTest extends TestCase
{
    use RefreshDatabase;

    private function semester(): Semester
    {
        return Semester::current() ?? Semester::factory()->create(['is_current' => true]);
    }

    private function offering(string $name = '数据库', int $capacity = 40, string $schedule = '周一 1-2 节'): CourseOffering
    {
        $teacher = User::factory()->teacher()->create();
        $course = Course::factory()->create([
            'name' => $name, 'teacher_id' => $teacher->id, 'credit' => 3, 'category' => '必修',
        ]);

        $offering = $course->currentOffering();
        $offering->forceFill([
            'capacity' => $capacity, 'schedule' => $schedule, 'status' => CourseOffering::STATUS_PUBLISHED,
        ])->save();

        return $offering->fresh();
    }

    public function test_enrollment_blocked_when_credit_cap_exceeded(): void
    {
        $student = User::factory()->student()->create(['grade_year' => 2023]);
        $semester = $this->semester();

        EnrollmentRound::create([
            'semester_id' => $semester->id, 'name' => '正选', 'phase' => 'main',
            'starts_at' => now()->subDay(), 'ends_at' => now()->addDay(),
            'credit_cap' => 3, 'is_active' => true,
        ]);

        $first = $this->offering('A 课');
        $second = $this->offering('B 课', 40, '周二 3-4 节');

        (new EnrollmentService)->enroll($student, $first);

        $this->expectException(\App\Exceptions\EnrollmentBlocked::class);
        (new EnrollmentService)->enroll($student, $second);
    }

    public function test_prerequisite_missing_blocks_enrollment(): void
    {
        $student = User::factory()->student()->create(['grade_year' => 2023]);
        $this->semester();

        $advanced = $this->offering('数据结构');
        $basic = Course::factory()->create(['name' => '高等数学']);
        CoursePrerequisite::create([
            'course_id' => $advanced->course_id,
            'prerequisite_id' => $basic->id,
            'min_score' => 60,
        ]);

        $failures = (new EnrollmentService)->prerequisiteFailures($student, $advanced->course);

        $this->assertNotEmpty($failures);
        $this->assertStringContainsString('高等数学', $failures[0]);
    }

    public function test_full_offering_goes_to_waitlist_and_promotes_after_withdraw(): void
    {
        $this->semester();
        $offering = $this->offering('满员课', 1);
        $offering->forceFill(['capacity' => 1])->save();

        $first = User::factory()->student()->create(['grade_year' => 2023]);
        $second = User::factory()->student()->create(['grade_year' => 2023]);

        (new EnrollmentService)->enroll($first, $offering);
        $result = (new EnrollmentService)->enroll($second, $offering);

        $this->assertSame('waitlisted', $result['status']);
        $this->assertDatabaseHas('waitlists', ['offering_id' => $offering->id, 'student_id' => $second->id, 'status' => 'waiting']);

        // 第一个学生退选 → 候补自动递补
        $enrollment = Enrollment::where('offering_id', $offering->id)->where('student_id', $first->id)->first();
        $enrollment->withdraw(null, '个人原因');
        $promoted = (new EnrollmentService)->promoteNext($offering->fresh());

        $this->assertNotNull($promoted);
        $this->assertSame($second->id, $promoted->student_id);
        $this->assertDatabaseHas('waitlists', ['offering_id' => $offering->id, 'student_id' => $second->id, 'status' => 'promoted']);
    }

    public function test_lottery_admits_waiting_students_by_grade_priority(): void
    {
        $semester = $this->semester();
        $offering = $this->offering('抽签课', 1);
        $round = EnrollmentRound::create([
            'semester_id' => $semester->id, 'name' => '预选', 'phase' => 'prelim',
            'starts_at' => now()->subDays(5), 'ends_at' => now()->addDays(5),
            'credit_cap' => 25, 'allows_lottery' => true, 'is_active' => true,
        ]);

        $senior = User::factory()->student()->create(['grade_year' => 2022]);
        $junior = User::factory()->student()->create(['grade_year' => 2024]);

        Waitlist::create(['offering_id' => $offering->id, 'student_id' => $junior->id, 'status' => 'waiting']);
        Waitlist::create(['offering_id' => $offering->id, 'student_id' => $senior->id, 'status' => 'waiting']);

        $result = (new EnrollmentService)->runLottery($round);

        $this->assertSame(1, $result['admitted']);
        $this->assertDatabaseHas('enrollments', ['offering_id' => $offering->id, 'student_id' => $senior->id, 'source' => 'lottery']);
        $this->assertDatabaseMissing('enrollments', ['offering_id' => $offering->id, 'student_id' => $junior->id]);
    }

    public function test_graduation_progress_reports_category_gaps(): void
    {
        $school = School::firstOrCreate(['code' => 'DEMO'], ['name' => '示例大学']);
        $department = Department::firstOrCreate(['school_id' => $school->id, 'code' => 'CS2'], ['name' => '计算机学院']);
        $major = Major::firstOrCreate(['department_id' => $department->id, 'code' => 'SE2'], ['name' => '软件工程']);
        $program = Program::create(['major_id' => $major->id, 'grade_year' => 2023, 'name' => '2023 方案', 'total_credits' => 20]);
        ProgramRule::create(['program_id' => $program->id, 'category' => '必修', 'min_credits' => 10]);
        ProgramRule::create(['program_id' => $program->id, 'category' => '选修', 'min_credits' => 10]);

        $student = User::factory()->student()->create(['major_id' => $major->id, 'program_id' => $program->id, 'grade_year' => 2023]);
        $offering = $this->offering('已修必修课');
        Enrollment::factory()->create([
            'course_id' => $offering->course_id, 'offering_id' => $offering->id, 'student_id' => $student->id,
            'score_status' => Enrollment::SCORE_PUBLISHED, 'total_score' => 88, 'published_at' => now(),
        ]);

        $progress = (new GraduationService)->progress($student->fresh());

        $this->assertFalse($progress['graduated']);
        $this->assertSame(3.0, (float) $progress['total_earned']);
        $this->assertNotEmpty($progress['missing']);
        $this->assertSame(20.0, (float) $progress['total_required']);
    }

    public function test_grade_appeal_resolution_notifies_student(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create();
        $offering = $this->offering('复核课');
        $enrollment = Enrollment::factory()->create([
            'course_id' => $offering->course_id, 'offering_id' => $offering->id, 'student_id' => $student->id,
            'score_status' => Enrollment::SCORE_PUBLISHED, 'total_score' => 58,
        ]);
        $appeal = GradeAppeal::create([
            'enrollment_id' => $enrollment->id, 'student_id' => $student->id,
            'reason' => '卷面分有误', 'status' => 'pending',
        ]);

        $this->actingAs($admin)->post("/admin/appeals/{$appeal->id}/resolve", [
            'decision' => 'approved', 'admin_note' => '经核对加 5 分',
        ])->assertRedirect()->assertSessionHas('status');

        $this->assertSame('approved', $appeal->fresh()->status);
        $this->assertDatabaseHas('messages', ['user_id' => $student->id, 'event' => 'appeal.approved']);
    }

    public function test_evaluation_requires_open_window_and_valid_scores(): void
    {
        $student = User::factory()->student()->create();
        $offering = $this->offering('评教课');
        Enrollment::factory()->create([
            'course_id' => $offering->course_id, 'offering_id' => $offering->id, 'student_id' => $student->id,
        ]);

        // 未开窗口时提交被拒
        $this->actingAs($student)->post("/student/evaluations/{$offering->id}", [
            'scores' => ['clarity' => 5, 'engagement' => 5, 'fairness' => 5, 'workload' => 5],
        ])->assertSessionHas('error');

        EvaluationWindow::create([
            'semester_id' => $offering->semester_id,
            'starts_at' => now()->subDay(), 'ends_at' => now()->addDay(), 'is_open' => true,
        ]);

        $this->actingAs($student)->post("/student/evaluations/{$offering->id}", [
            'scores' => ['clarity' => 5, 'engagement' => 4, 'fairness' => 5, 'workload' => 4],
            'comment' => '不错',
        ])->assertSessionHas('status');

        $this->assertDatabaseHas('evaluations', ['offering_id' => $offering->id, 'student_id' => $student->id]);
    }

    public function test_warning_scan_flags_failed_credits(): void
    {
        $semester = $this->semester();
        $student = User::factory()->student()->create(['enrollment_status' => User::STATUS_ACTIVE]);
        $offering = $this->offering('挂科课');

        $second = $this->offering('挂科课二', 40, '周三 5-6 节');

        foreach ([$offering, $second] as $failed) {
            Enrollment::factory()->create([
                'course_id' => $failed->course_id, 'offering_id' => $failed->id, 'student_id' => $student->id,
                'score_status' => Enrollment::SCORE_PUBLISHED, 'total_score' => 45, 'published_at' => now(),
            ]);
        }

        (new WarningService)->scan($semester);

        $this->assertDatabaseHas('academic_warnings', ['user_id' => $student->id, 'type' => 'failed_credits']);
        $this->assertDatabaseHas('messages', ['user_id' => $student->id, 'event' => 'warning.created']);
    }

    public function test_offering_approval_flow(): void
    {
        $admin = User::factory()->admin()->create();
        $offering = $this->offering('待审课');
        $offering->forceFill(['approval_status' => CourseOffering::APPROVAL_SUBMITTED])->save();

        $this->actingAs($admin)->post("/admin/approvals/{$offering->id}/approve")
            ->assertRedirect()->assertSessionHas('status');

        $this->assertSame(CourseOffering::APPROVAL_APPROVED, $offering->fresh()->approval_status);
    }

    public function test_exam_room_conflict_is_detected(): void
    {
        $room = Room::create(['name' => 'A101', 'capacity' => 60]);
        $first = $this->offering('考试课一');
        $second = $this->offering('考试课二');

        foreach ([$first, $second] as $offering) {
            ExamSchedule::create([
                'offering_id' => $offering->id, 'exam_date' => now()->addWeek()->toDateString(),
                'starts_at' => '09:00', 'ends_at' => '11:00', 'room_id' => $room->id,
            ]);
        }

        $issues = (new \App\Services\SchedulingService)->examConflicts(ExamSchedule::first());

        $this->assertNotEmpty($issues);
        $this->assertStringContainsString('考场冲突', $issues[0]);
    }

    public function test_transcript_verification_public_page(): void
    {
        $student = User::factory()->student()->create();
        $this->actingAs($student)->get('/student/transcript-code')->assertOk();

        $code = $student->fresh()->transcriptCode();

        $this->get('/verify?code=' . $code)->assertOk()->assertSee('验真通过');
        $this->get('/verify?code=NOT-EXIST')->assertOk()->assertSee('验真失败');
    }

    public function test_api_token_guards_read_endpoints(): void
    {
        $admin = User::factory()->admin()->create();
        $plain = 'sm_test_token_123456';
        ApiToken::create([
            'user_id' => $admin->id, 'name' => '测试', 'token_hash' => ApiToken::hashToken($plain),
            'abilities_json' => ['read'], 'expires_at' => now()->addDay(),
        ]);

        $this->getJson('/api/v1/scores')->assertUnauthorized();
        $this->getJson('/api/v1/me', ['X-Api-Token' => $plain])->assertOk()->assertJsonPath('data.name', $admin->name);
        $this->getJson('/api/v1/students/0000/scores', ['X-Api-Token' => $plain])->assertForbidden();
    }

    public function test_audit_log_builds_hash_chain(): void
    {
        $admin = User::factory()->admin()->create();

        \App\Support\Audit::record('test.first', null, '第一条', [], $admin);
        \App\Support\Audit::record('test.second', null, '第二条', [], $admin);

        $second = AuditLog::where('action', 'test.second')->first();
        $first = AuditLog::where('action', 'test.first')->first();

        $this->assertNotNull($second->hash);
        $this->assertSame($first->hash, $second->prev_hash);
    }

    public function test_status_change_approval_updates_student_status(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create(['enrollment_status' => User::STATUS_ACTIVE]);

        $log = \App\Models\StudentStatusLog::create([
            'user_id' => $student->id, 'type' => 'suspend', 'status' => 'pending',
            'effective_semester_id' => $this->semester()->id, 'reason' => '身体原因',
        ]);

        $this->actingAs($admin)->post("/admin/status/{$log->id}/approve")->assertSessionHas('status');

        $this->assertSame(User::STATUS_SUSPENDED, $student->fresh()->enrollment_status);
    }

    public function test_admin_ops_pages_render(): void
    {
        $admin = User::factory()->admin()->create();
        $this->semester();
        GpaRule::create(['grade_year' => null, 'scale' => '4.0', 'table_json' => GpaRule::defaultTable(), 'is_active' => true]);

        foreach ([
            '/admin/ops', '/admin/org', '/admin/status', '/admin/rounds', '/admin/approvals',
            '/admin/changes', '/admin/rooms', '/admin/exams', '/admin/appeals', '/admin/gpa',
            '/admin/evaluations', '/admin/warnings', '/admin/workload', '/admin/messages', '/admin/tokens',
        ] as $path) {
            $this->actingAs($admin)->get($path)->assertOk();
        }
    }
}
