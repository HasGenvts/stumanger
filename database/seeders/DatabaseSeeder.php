<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\Course;
use App\Models\CourseOffering;
use App\Models\Enrollment;
use App\Models\Role;
use App\Models\ScoreWeight;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * 移植自原项目的 sqlfile/scoremanger.sql，并按二期流程补演示数据：
     * 角色 3 个、账号 9 个、课程 7 门、当前学期 + 已归档学期、带课表的开课实例、
     * 已发布 / 待发布 / 未提交 三种成绩状态、一条退选记录、三条公告。
     * 所有演示账号密码统一为 admin，仅用于本地演示。
     */
    public function run(): void
    {
        $roles = [
            Role::ADMIN => Role::firstOrCreate(['slug' => Role::ADMIN], ['name' => '教务管理员']),
            Role::TEACHER => Role::firstOrCreate(['slug' => Role::TEACHER], ['name' => '教师']),
            Role::STUDENT => Role::firstOrCreate(['slug' => Role::STUDENT], ['name' => '学生']),
        ];

        // 内置角色的默认权限落库，后台「权限」页可以直接改
        $defaults = \App\Support\Permissions::defaults();
        foreach ($roles as $slug => $role) {
            if ($role->permissionKeys() === []) {
                $role->syncPermissions($defaults[$slug] ?? []);
            }
        }

        $users = [
            ['username' => 'admin', 'name' => '教务管理员', 'role' => Role::ADMIN, 'student_no' => null, 'class_name' => null],
            ['username' => 'stu1', 'name' => '学生一', 'role' => Role::STUDENT, 'student_no' => '1001', 'class_name' => '软件工程2班'],
            ['username' => 'stu2', 'name' => '学生二', 'role' => Role::STUDENT, 'student_no' => '1002', 'class_name' => '软件工程1班'],
            ['username' => 'stu3', 'name' => '学生三', 'role' => Role::STUDENT, 'student_no' => '1003', 'class_name' => '软件工程3班'],
            ['username' => 'tea1', 'name' => '老师1', 'role' => Role::TEACHER, 'student_no' => null, 'class_name' => null],
            ['username' => 'tea2', 'name' => '老师2', 'role' => Role::TEACHER, 'student_no' => null, 'class_name' => null],
            ['username' => 'tea3', 'name' => '老师3', 'role' => Role::TEACHER, 'student_no' => null, 'class_name' => null],
            ['username' => 'tea4', 'name' => '老师4', 'role' => Role::TEACHER, 'student_no' => null, 'class_name' => null],
            ['username' => 'tea10', 'name' => '老师10', 'role' => Role::TEACHER, 'student_no' => null, 'class_name' => '软件工程3'],
        ];

        foreach ($users as $item) {
            User::firstOrCreate(['username' => $item['username']], [
                'name' => $item['name'],
                'role_id' => $roles[$item['role']]->id,
                'student_no' => $item['student_no'],
                'class_name' => $item['class_name'],
                'password' => Hash::make('admin'),
            ]);
        }

        $courses = [
            ['name' => '大学物理', 'teacher' => 'tea1', 'description' => '力学与电磁学基础', 'schedule' => '周一 1-2 节 · 教学楼 A305', 'capacity' => 60],
            ['name' => '大学英语', 'teacher' => 'tea2', 'description' => '听说读写综合训练', 'schedule' => '周一 3-4 节 · 教学楼 B201', 'capacity' => 50],
            ['name' => '数据库', 'teacher' => 'tea1', 'description' => '关系模型与 SQL', 'schedule' => '周二 1-2 节 · 信息楼 C102', 'capacity' => 45],
            ['name' => '软件工程', 'teacher' => 'tea3', 'description' => '需求、设计与项目管理', 'schedule' => '周二 3-4 节 · 信息楼 C203', 'capacity' => 40],
            ['name' => '数据结构', 'teacher' => 'tea4', 'description' => '线性表、树与图', 'schedule' => '周三 1-2 节 · 信息楼 C305', 'capacity' => 40],
            ['name' => '大学体育', 'teacher' => 'tea4', 'description' => '体能与球类', 'schedule' => '周三 5-6 节 · 体育馆', 'capacity' => 80],
            ['name' => '大学物理a', 'teacher' => 'tea1', 'description' => '大学物理提高班', 'schedule' => '周四 3-4 节 · 教学楼 A306', 'capacity' => 30],
        ];

        $semester = Semester::current();

        $offerings = [];
        foreach ($courses as $item) {
            $teacher = User::where('username', $item['teacher'])->first();
            $course = Course::firstOrCreate(['name' => $item['name']], [
                'code' => strtoupper(substr(md5($item['name']), 0, 6)),
                'credit' => 3,
                'teacher_id' => $teacher?->id,
                'description' => $item['description'],
            ]);
            ScoreWeight::firstOrCreate(['course_id' => $course->id], [
                'usual' => 0.2, 'midterm' => 0.2, 'lab' => 0.2, 'final' => 0.4,
            ]);

            $offerings[$item['name']] = CourseOffering::updateOrCreate(
                ['course_id' => $course->id, 'semester_id' => $semester->id],
                [
                    'teacher_id' => $teacher?->id,
                    'capacity' => $item['capacity'],
                    'schedule' => $item['schedule'],
                    'status' => CourseOffering::STATUS_PUBLISHED,
                    'enroll_start' => now()->subDays(30),
                    'enroll_end' => now()->addDays(30),
                    'withdraw_end' => now()->addDays(30),
                ]
            );
        }

        // 原始成绩：学生 => [课程, 平时, 期中, 实验, 期末, 状态]
        $scores = [
            ['学生一', '大学物理', 90, 90, 90, 80, 'published'],
            ['学生一', '大学英语', 90, 90, 90, 90, 'published'],
            ['学生一', '数据库', 80, 60, 80, 70, 'published'],
            ['学生一', '软件工程', 85, 90, 90, 90, 'published'],
            ['学生一', '数据结构', 85, 90, 90, 90, 'published'],
            ['学生一', '大学体育', 95, 90, 90, 90, 'published'],
            ['学生二', '大学英语', 70, 90, 90, 90, 'published'],
            ['学生二', '数据结构', 85, 90, 90, 90, 'submitted'], // 教师已提交，等教务发布
            ['学生二', '数据库', 88, 76, 92, 84, 'draft'],      // 未提交，仅教师可见
        ];

        $admin = User::where('username', 'admin')->first();
        $adminId = $admin?->id;

        foreach ($scores as [$studentName, $courseName, $usual, $midterm, $lab, $final, $status]) {
            $student = User::where('name', $studentName)->first();
            $offering = $offerings[$courseName] ?? null;
            if (!$student || !$offering) {
                continue;
            }

            $enrollment = Enrollment::firstOrCreate(
                ['course_id' => $offering->course_id, 'student_id' => $student->id],
                [
                    'offering_id' => $offering->id,
                    'usual_score' => $usual,
                    'midterm_score' => $midterm,
                    'lab_score' => $lab,
                    'final_score' => $final,
                ]
            );
            $enrollment->recalculate();

            if ($status === 'submitted') {
                $enrollment->submit();
            } elseif ($status === 'published') {
                $enrollment->submit();
                $enrollment->publish($admin);
            }
        }

        // 一条退选记录（教务代退，带原因），演示软退选与留痕
        $sportsOffering = $offerings['大学体育'];
        $stu3 = User::where('username', 'stu3')->first();
        $withdrawn = Enrollment::firstOrCreate(
            ['course_id' => $sportsOffering->course_id, 'student_id' => $stu3->id],
            ['offering_id' => $sportsOffering->id]
        );
        if ($withdrawn->status !== 'withdrawn') {
            $withdrawn->withdraw($admin, '与专业实习时间冲突');
        }

        // 已归档学期：2025-2026 秋季，用于演示归档 / 复制开课
        $archived = Semester::firstOrCreate(['name' => '2025-2026 秋季学期'], [
            'starts_on' => '2025-09-01',
            'ends_on' => '2026-01-15',
            'is_current' => false,
            'status' => Semester::STATUS_ARCHIVED,
            'archived_at' => '2026-01-20 10:00:00',
        ]);
        if ($physics = Course::where('name', '大学物理')->first()) {
            CourseOffering::firstOrCreate(
                ['course_id' => $physics->id, 'semester_id' => $archived->id],
                [
                    'teacher_id' => $physics->teacher_id,
                    'capacity' => 60,
                    'schedule' => '周一 1-2 节 · 教学楼 A305',
                    'status' => CourseOffering::STATUS_GRADED,
                    'grades_submitted_at' => '2026-01-10 12:00:00',
                    'grades_published_at' => '2026-01-12 12:00:00',
                ]
            );
        }

        // 公告
        $announcements = [
            ['title' => '2026-2027 秋季学期成绩发布说明', 'audience' => 'all', 'is_pinned' => true,
                'body' => "本学期成绩由任课教师录入并提交，教务审核后统一发布。\n发布后学生可在「我的成绩」中查看绩点与等级，成绩有问题请在发布后两周内联系任课教师。", 'days' => -3],
            ['title' => '选课截止时间提醒', 'audience' => 'student', 'is_pinned' => false,
                'body' => '本轮选课将于 30 天后截止，退选同步截止；逾期需到教务办理。选课时系统会自动检测上课时间冲突。', 'days' => -1],
            ['title' => '成绩录入规范（教师）', 'audience' => 'teacher', 'is_pinned' => false,
                'body' => "请按平时 / 期中 / 实验 / 期末四项录入，缺考、缓考、免修请在备注列标注。\n整班录完后点击「提交整班成绩」，提交后需教务撤回才能修改。", 'days' => -2],
        ];
        foreach ($announcements as $item) {
            Announcement::firstOrCreate(['title' => $item['title']], [
                'body' => $item['body'],
                'audience' => $item['audience'],
                'is_pinned' => $item['is_pinned'],
                'created_by' => $adminId,
                'published_at' => now()->addDays($item['days']),
            ]);
        }

        // 第 5 批教学运营演示数据
        $this->call(AcademicOpsSeeder::class);
    }
}
