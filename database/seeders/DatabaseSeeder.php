<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Role;
use App\Models\ScoreWeight;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * 移植自原项目的 sqlfile/scoremanger.sql（角色 3 个、用户 9 个、课程 7 门、选课成绩 8 条）。
     * 所有演示账号密码统一为 admin，仅用于本地演示。
     */
    public function run(): void
    {
        $roles = [
            Role::ADMIN => Role::firstOrCreate(['slug' => Role::ADMIN], ['name' => '教务管理员']),
            Role::TEACHER => Role::firstOrCreate(['slug' => Role::TEACHER], ['name' => '教师']),
            Role::STUDENT => Role::firstOrCreate(['slug' => Role::STUDENT], ['name' => '学生']),
        ];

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
            ['name' => '大学物理', 'teacher' => 'tea1', 'description' => '力学与电磁学基础'],
            ['name' => '大学英语', 'teacher' => 'tea2', 'description' => '听说读写综合训练'],
            ['name' => '数据库', 'teacher' => 'tea1', 'description' => '关系模型与 SQL'],
            ['name' => '软件工程', 'teacher' => 'tea3', 'description' => '需求、设计与项目管理'],
            ['name' => '数据结构', 'teacher' => 'tea4', 'description' => '线性表、树与图'],
            ['name' => '大学体育', 'teacher' => 'tea4', 'description' => '体能与球类'],
            ['name' => '大学物理a', 'teacher' => 'tea1', 'description' => '大学物理提高班'],
        ];

        foreach ($courses as $item) {
            $teacher = User::where('username', $item['teacher'])->first();
            $course = Course::firstOrCreate(['name' => $item['name']], [
                'teacher_id' => $teacher?->id,
                'description' => $item['description'],
            ]);
            ScoreWeight::firstOrCreate(['course_id' => $course->id], [
                'usual' => 0.2, 'midterm' => 0.2, 'lab' => 0.2, 'final' => 0.4,
            ]);
        }

        // 原始成绩：course 名 => [学生, 平时, 期中, 实验, 期末]
        $scores = [
            ['学生一', '大学物理', 90, 90, 90, 80],
            ['学生一', '大学英语', 90, 90, 90, 90],
            ['学生一', '数据库', 80, 60, 80, 70],
            ['学生一', '软件工程', 85, 90, 90, 90],
            ['学生一', '数据结构', 85, 90, 90, 90],
            ['学生一', '大学体育', 95, 90, 90, 90],
            ['学生二', '大学英语', 70, 90, 90, 90],
            ['学生二', '数据结构', 85, 90, 90, 90],
        ];

        foreach ($scores as [$studentName, $courseName, $usual, $midterm, $lab, $final]) {
            $student = User::where('name', $studentName)->first();
            $course = Course::where('name', $courseName)->first();
            if (!$student || !$course) {
                continue;
            }
            $enrollment = Enrollment::firstOrCreate(
                ['course_id' => $course->id, 'student_id' => $student->id],
                ['usual_score' => $usual, 'midterm_score' => $midterm, 'lab_score' => $lab, 'final_score' => $final]
            );
            $enrollment->recalculate();
        }
    }
}
