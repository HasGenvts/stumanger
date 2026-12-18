<?php

namespace Database\Seeders;

use App\Models\AcademicWarning;
use App\Models\ApiToken;
use App\Models\ChangeRequest;
use App\Models\Course;
use App\Models\CourseOffering;
use App\Models\CoursePrerequisite;
use App\Models\Enrollment;
use App\Models\EnrollmentRound;
use App\Models\Evaluation;
use App\Models\EvaluationWindow;
use App\Models\ExamSchedule;
use App\Models\GpaRule;
use App\Models\GradeAppeal;
use App\Models\Major;
use App\Models\Message;
use App\Models\Program;
use App\Models\ProgramRule;
use App\Models\Room;
use App\Models\Semester;
use App\Models\StudentStatusLog;
use App\Models\User;
use App\Models\Waitlist;
use Illuminate\Database\Seeder;

/** 第 5 批：教学运营演示数据（轮次、教室、培养方案、考试、评教、预警、消息、Token） */
class AcademicOpsSeeder extends Seeder
{
    public function run(): void
    {
        $semester = Semester::current();
        $admin = User::where('username', 'admin')->first();
        $students = User::whereHas('role', fn ($q) => $q->where('slug', 'student'))->get();
        $teachers = User::whereHas('role', fn ($q) => $q->where('slug', 'teacher'))->get();
        $offerings = CourseOffering::where('semester_id', $semester->id)->with('course')->get();

        // ---------- 教室 ----------
        $rooms = collect([
            ['name' => 'A101', 'building' => '教学楼 A', 'capacity' => 120],
            ['name' => 'A203', 'building' => '教学楼 A', 'capacity' => 60],
            ['name' => 'B305', 'building' => '实验楼 B', 'capacity' => 45],
            ['name' => '机房 301', 'building' => '信息楼', 'capacity' => 80],
        ])->map(fn ($row) => Room::firstOrCreate(['name' => $row['name']], $row));

        // 给开课实例挂教室与系数
        foreach ($offerings as $index => $offering) {
            $offering->forceFill([
                'room_id' => $rooms[$index % $rooms->count()]->id,
                'coefficient' => in_array($offering->course?->category, ['实践', '通识'], true) ? 1.2 : 1.0,
                'approval_status' => $index === 0 ? CourseOffering::APPROVAL_SUBMITTED : CourseOffering::APPROVAL_APPROVED,
            ])->save();
        }

        // ---------- 专业 / 培养方案 ----------
        $se = Major::where('code', 'SE')->first();
        if ($se) {
            $students->each(fn (User $student) => $student->forceFill([
                'major_id' => $student->major_id ?: $se->id,
                'grade_year' => $student->grade_year ?: 2023,
                'enrollment_status' => $student->enrollment_status ?: User::STATUS_ACTIVE,
            ])->save());

            $program = Program::firstOrCreate(
                ['major_id' => $se->id, 'grade_year' => 2023, 'version' => 'v1'],
                ['name' => '2023 级软件工程培养方案', 'total_credits' => 160, 'is_active' => true],
            );

            foreach (['必修' => 100, '选修' => 30, '通识' => 20, '实践' => 10] as $category => $min) {
                ProgramRule::firstOrCreate(['program_id' => $program->id, 'category' => $category], ['min_credits' => $min]);
            }

            $students->each(fn (User $student) => $student->forceFill(['program_id' => $program->id])->save());
        }

        // ---------- 先修课：数据结构 需要 高等数学 ≥ 60 ----------
        $ds = Course::where('name', 'like', '%数据结构%')->first();
        $math = Course::where('name', 'like', '%高等数学%')->orWhere('name', 'like', '%高数%')->first();
        if ($ds && $math) {
            CoursePrerequisite::firstOrCreate(
                ['course_id' => $ds->id, 'prerequisite_id' => $math->id],
                ['min_score' => 60],
            );
        }

        // ---------- 绩点规则 ----------
        GpaRule::firstOrCreate(
            ['grade_year' => 2023],
            ['scale' => '4.0', 'table_json' => GpaRule::defaultTable(), 'is_active' => true],
        );

        // ---------- 选课轮次 ----------
        $round = EnrollmentRound::firstOrCreate(
            ['semester_id' => $semester->id, 'name' => $semester->name . ' 正选'],
            [
                'phase' => 'main',
                'starts_at' => now()->subDays(3),
                'ends_at' => now()->addDays(20),
                'credit_cap' => 25,
                'allows_lottery' => false,
                'is_active' => true,
            ],
        );

        Enrollment::whereNull('round_id')->update(['round_id' => $round->id]);

        EnrollmentRound::firstOrCreate(
            ['semester_id' => $semester->id, 'name' => $semester->name . ' 预选（志愿抽签）'],
            [
                'phase' => 'prelim',
                'starts_at' => now()->subDays(30),
                'ends_at' => now()->subDays(10),
                'credit_cap' => 28,
                'allows_lottery' => true,
                'is_active' => false,
            ],
        );

        // ---------- 候补：让 stu3 候补一门已满的课 ----------
        $target = $offerings->firstWhere(fn ($o) => $o->course?->name === '大学体育') ?? $offerings->first();
        $stu3 = User::where('username', 'stu3')->first();
        if ($target && $stu3) {
            Waitlist::firstOrCreate(
                ['offering_id' => $target->id, 'student_id' => $stu3->id],
                ['status' => Waitlist::STATUS_WAITING],
            );
        }

        // ---------- 调课申请 ----------
        $teacher = $teachers->first();
        if ($teacher && $offerings->isNotEmpty()) {
            $own = $offerings->firstWhere('teacher_id', $teacher->id) ?? $offerings->first();
            ChangeRequest::firstOrCreate(
                ['offering_id' => $own->id, 'requested_by' => $teacher->id, 'status' => 'pending'],
                [
                    'type' => 'change',
                    'from_schedule' => $own->schedule,
                    'to_schedule' => '周四 5-6 节 · 教学楼 A203',
                    'reason' => '与学院教学研讨会时间冲突，申请调整到周四下午',
                ],
            );
        }

        // ---------- 考试安排 ----------
        foreach ($offerings->take(3) as $index => $offering) {
            ExamSchedule::firstOrCreate(
                ['offering_id' => $offering->id, 'exam_date' => now()->addWeeks(8)->addDays($index)->toDateString(), 'starts_at' => '09:00'],
                [
                    'ends_at' => '11:00',
                    'room_id' => $rooms[$index % $rooms->count()]->id,
                    'invigilator_id' => $teachers[$index % max(1, $teachers->count())]?->id,
                    'note' => '闭卷',
                ],
            );
        }

        // ---------- 评教窗口 + 已提交评教 ----------
        $window = EvaluationWindow::firstOrCreate(
            ['semester_id' => $semester->id],
            [
                'starts_at' => now()->subDays(5),
                'ends_at' => now()->addDays(15),
                'require_before_scores' => false,
                'is_open' => true,
            ],
        );

        $stu1 = User::where('username', 'stu1')->first();
        if ($stu1 && $offerings->isNotEmpty()) {
            Evaluation::firstOrCreate(
                ['offering_id' => $offerings[0]->id, 'student_id' => $stu1->id],
                [
                    'scores_json' => ['clarity' => 5, 'engagement' => 4, 'fairness' => 5, 'workload' => 4],
                    'comment' => '讲解清楚，作业量适中，希望多些课堂练习。',
                    'submitted_at' => now()->subDay(),
                ],
            );
            Evaluation::firstOrCreate(
                ['offering_id' => $offerings[1]->id, 'student_id' => $stu1->id],
                [
                    'scores_json' => ['clarity' => 4, 'engagement' => 4, 'fairness' => 4, 'workload' => 3],
                    'comment' => '内容偏多，建议拆成两学期。',
                    'submitted_at' => now()->subHours(6),
                ],
            );
        }

        // ---------- 学籍异动（待审批） ----------
        $stu2 = User::where('username', 'stu2')->first();
        if ($stu2) {
            StudentStatusLog::firstOrCreate(
                ['user_id' => $stu2->id, 'type' => 'suspend', 'status' => 'pending'],
                [
                    'effective_semester_id' => $semester->id,
                    'reason' => '因身体原因需休学一学期，附三甲医院诊断证明',
                    'requested_by' => $stu2->id,
                ],
            );
        }

        // ---------- 成绩复核（待处理） ----------
        $enrollment = Enrollment::where('student_id', $stu1?->id)->where('score_status', Enrollment::SCORE_PUBLISHED)->first();
        if ($enrollment) {
            GradeAppeal::firstOrCreate(
                ['enrollment_id' => $enrollment->id, 'status' => 'pending'],
                ['student_id' => $enrollment->student_id, 'reason' => '期末卷面分与预估差距较大，申请复核卷面'],
            );
        }

        // ---------- 学业预警 ----------
        if ($stu2) {
            AcademicWarning::firstOrCreate(
                ['user_id' => $stu2->id, 'semester_id' => $semester->id, 'type' => 'gpa_low'],
                ['level' => 'normal', 'message' => '本学期 GPA 1.42，低于 1.5 预警线'],
            );
        }

        // ---------- 消息 ----------
        foreach ($students as $student) {
            Message::firstOrCreate(
                ['user_id' => $student->id, 'event' => 'system', 'title' => '欢迎使用新版教务系统'],
                [
                    'channel' => 'inapp',
                    'body' => '选课、成绩、评教、学籍异动都可以在这里办；有问题请点右上角个人中心联系教务。',
                    'sent_at' => now()->subDays(2),
                ],
            );
        }

        // ---------- API Token（演示，值固定方便测试） ----------
        $demoToken = 'sm_demo_token_for_local_testing';
        ApiToken::firstOrCreate(
            ['name' => '演示只读 Token'],
            [
                'user_id' => $admin?->id,
                'token_hash' => ApiToken::hashToken($demoToken),
                'abilities_json' => ['read', 'read.all'],
                'expires_at' => now()->addYear(),
            ],
        );

        $this->command?->info('教学运营演示数据已就绪：教室 ' . $rooms->count() . ' 间、轮次 2 个、考试 3 场、评教 2 份');
    }
}
