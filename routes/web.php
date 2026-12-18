<?php

use App\Http\Controllers\Admin\AnnouncementController as AdminAnnouncementController;
use App\Http\Controllers\Admin\ApiTokenController;
use App\Http\Controllers\Admin\AppealController as AdminAppealController;
use App\Http\Controllers\Admin\ApprovalController;
use App\Http\Controllers\Admin\AuditController;
use App\Http\Controllers\Admin\ChangeRequestController as AdminChangeController;
use App\Http\Controllers\Admin\CourseController as AdminCourseController;
use App\Http\Controllers\Admin\EvaluationAdminController;
use App\Http\Controllers\Admin\ExamController as AdminExamController;
use App\Http\Controllers\Admin\GpaRuleController;
use App\Http\Controllers\Admin\MessageController as AdminMessageController;
use App\Http\Controllers\Admin\OfferingController;
use App\Http\Controllers\Admin\OpsController;
use App\Http\Controllers\Admin\OrganizationController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\RoomController;
use App\Http\Controllers\Admin\RoundController;
use App\Http\Controllers\Admin\ScoreController as AdminScoreController;
use App\Http\Controllers\Admin\SemesterController;
use App\Http\Controllers\Admin\StatsController;
use App\Http\Controllers\Admin\StudentStatusController as AdminStudentStatusController;
use App\Http\Controllers\Admin\TrashController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WarningController;
use App\Http\Controllers\Admin\WorkloadController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Student\AppealController as StudentAppealController;
use App\Http\Controllers\Student\EvaluationController as StudentEvaluationController;
use App\Http\Controllers\Student\MessageController as StudentMessageController;
use App\Http\Controllers\Student\ScoreController as StudentScoreController;
use App\Http\Controllers\Student\StatusController as StudentStatusController;
use App\Http\Controllers\Teacher\ChangeRequestController as TeacherChangeController;
use App\Http\Controllers\Teacher\DutyController as TeacherDutyController;
use App\Http\Controllers\Teacher\ScoreController as TeacherScoreController;
use App\Http\Controllers\TimetableController;
use App\Http\Controllers\VerifyController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');
Route::get('/health', HealthController::class)->name('health');

// 成绩单验真：公开页面，用人单位不登录也能核验
Route::get('/verify', [VerifyController::class, 'show'])->name('verify.show');

// ---------- 游客 ----------
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    // 登录节流：同一 IP 每分钟最多 5 次尝试，挡住撞库
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('login.attempt');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// ---------- 已登录 ----------
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // 个人中心（首登改密期间唯一可访问的业务页）
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    Route::middleware(\App\Http\Middleware\ForcePasswordChange::class)->group(function () {
        // 公告
        Route::get('/announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
        Route::post('/announcements/{announcement}/read', [AnnouncementController::class, 'read'])->name('announcements.read');

        // 课表（学生 / 教师）
        Route::get('/timetable', [TimetableController::class, 'index'])->name('timetable.index');
        Route::get('/timetable.ics', [TimetableController::class, 'ics'])->name('timetable.ics');

        // 导出：成绩册 / 名单（管理员或本课教师）
        Route::get('/offerings/{offering}/export/scores', [ExportController::class, 'scores'])->name('exports.scores');
        Route::get('/offerings/{offering}/export/roster', [ExportController::class, 'roster'])->name('exports.roster');
        // 成绩单 PDF：本人或管理员
        Route::get('/users/{user}/transcript.pdf', [ExportController::class, 'transcript'])->name('exports.transcript');

        // ---------- 管理员 ----------
        Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () {
            Route::get('/', [DashboardController::class, 'admin'])->name('dashboard');

            Route::resource('courses', AdminCourseController::class)->except(['show']);

            // 学期与开课
            Route::get('semesters', [SemesterController::class, 'index'])->name('semesters.index');
            Route::post('semesters', [SemesterController::class, 'store'])->name('semesters.store');
            Route::put('semesters/{semester}/current', [SemesterController::class, 'setCurrent'])->name('semesters.current');
            Route::post('semesters/{semester}/archive', [SemesterController::class, 'archive'])->name('semesters.archive');
            Route::post('semesters/{semester}/reopen', [SemesterController::class, 'reopen'])->name('semesters.reopen');
            Route::post('semesters/{semester}/copy', [SemesterController::class, 'copy'])->name('semesters.copy');
            Route::get('offerings/{offering}/edit', [OfferingController::class, 'edit'])->name('offerings.edit');
            Route::put('offerings/{offering}', [OfferingController::class, 'update'])->name('offerings.update');
            Route::post('offerings/{offering}/toggle', [OfferingController::class, 'toggleEnrollment'])->name('offerings.toggle');

            // 权重与成绩
            Route::get('courses/{course}/weights', [AdminScoreController::class, 'editWeights'])->name('weights.edit');
            Route::put('courses/{course}/weights', [AdminScoreController::class, 'updateWeights'])->name('weights.update');
            Route::get('scores', [AdminScoreController::class, 'index'])->name('scores.index');
            Route::get('scores/{enrollment}/edit', [AdminScoreController::class, 'edit'])->name('scores.edit');
            Route::put('scores/{enrollment}', [AdminScoreController::class, 'update'])->name('scores.update');
            Route::post('enrollments/{enrollment}/withdraw', [AdminScoreController::class, 'withdraw'])->name('scores.withdraw');
            Route::post('offerings/{offering}/grades/publish', [AdminScoreController::class, 'publish'])
                ->middleware('permission:grades.publish')->name('grades.publish');
            Route::post('offerings/{offering}/grades/unpublish', [AdminScoreController::class, 'unpublish'])
                ->middleware('permission:grades.publish')->name('grades.unpublish');

            // 账号
            Route::get('users', [UserController::class, 'index'])->middleware('permission:users.manage')->name('users.index');
            Route::get('users/create', [UserController::class, 'create'])->middleware('permission:users.manage')->name('users.create');
            Route::post('users', [UserController::class, 'store'])->middleware('permission:users.manage')->name('users.store');
            Route::post('users/import', [UserController::class, 'import'])->middleware('permission:users.manage')->name('users.import');
            Route::get('users/{user}/edit', [UserController::class, 'edit'])->middleware('permission:users.manage')->name('users.edit');
            Route::put('users/{user}', [UserController::class, 'update'])->middleware('permission:users.manage')->name('users.update');
            Route::delete('users/{user}', [UserController::class, 'destroy'])->middleware('permission:users.manage')->name('users.destroy');
            Route::post('users/{user}/unlock', [UserController::class, 'unlock'])->middleware('permission:users.manage')->name('users.unlock');

            // 公告
            Route::get('announcements', [AdminAnnouncementController::class, 'index'])->name('announcements.index');
            Route::post('announcements', [AdminAnnouncementController::class, 'store'])->name('announcements.store');
            Route::delete('announcements/{announcement}', [AdminAnnouncementController::class, 'destroy'])->name('announcements.destroy');

            // 审计 / 统计 / 回收站 / 权限
            Route::get('audit', [AuditController::class, 'index'])->middleware('permission:audit.view')->name('audit.index');
            Route::get('stats', [StatsController::class, 'index'])->middleware('permission:stats.view')->name('stats.index');
            Route::get('trash', [TrashController::class, 'index'])->middleware('permission:trash.manage')->name('trash.index');
            Route::post('trash/{type}/{id}/restore', [TrashController::class, 'restore'])->middleware('permission:trash.manage')->name('trash.restore');
            Route::delete('trash/{type}/{id}', [TrashController::class, 'purge'])->middleware('permission:trash.manage')->name('trash.purge');
            Route::get('roles', [RoleController::class, 'index'])->middleware('permission:roles.manage')->name('roles.index');
            Route::put('roles/{role}', [RoleController::class, 'update'])->middleware('permission:roles.manage')->name('roles.update');

            // ---------- 教学运营（第 5 批 25 项） ----------
            Route::get('ops', [OpsController::class, 'index'])->name('ops.index');

            // 组织与培养方案
            Route::get('org', [OrganizationController::class, 'index'])->middleware('permission:org.manage')->name('org.index');
            Route::post('org/schools', [OrganizationController::class, 'storeSchool'])->middleware('permission:org.manage')->name('org.schools.store');
            Route::post('org/departments', [OrganizationController::class, 'storeDepartment'])->middleware('permission:org.manage')->name('org.departments.store');
            Route::post('org/majors', [OrganizationController::class, 'storeMajor'])->middleware('permission:org.manage')->name('org.majors.store');
            Route::post('org/programs', [OrganizationController::class, 'storeProgram'])->middleware('permission:org.manage')->name('org.programs.store');
            Route::put('org/programs/{program}', [OrganizationController::class, 'updateProgram'])->middleware('permission:org.manage')->name('org.programs.update');

            // 学籍异动
            Route::get('status', [AdminStudentStatusController::class, 'index'])->middleware('permission:org.manage')->name('status.index');
            Route::post('status/{log}/approve', [AdminStudentStatusController::class, 'approve'])->middleware('permission:org.manage')->name('status.approve');
            Route::post('status/{log}/reject', [AdminStudentStatusController::class, 'reject'])->middleware('permission:org.manage')->name('status.reject');

            // 选课轮次 / 抽签 / 候补
            Route::get('rounds', [RoundController::class, 'index'])->middleware('permission:rounds.manage')->name('rounds.index');
            Route::post('rounds', [RoundController::class, 'store'])->middleware('permission:rounds.manage')->name('rounds.store');
            Route::post('rounds/{round}/toggle', [RoundController::class, 'toggle'])->middleware('permission:rounds.manage')->name('rounds.toggle');
            Route::post('rounds/{round}/lottery', [RoundController::class, 'lottery'])->middleware('permission:rounds.manage')->name('rounds.lottery');
            Route::post('waitlists/{waitlist}/promote', [RoundController::class, 'promote'])->middleware('permission:rounds.manage')->name('waitlists.promote');
            Route::post('waitlists/{waitlist}/cancel', [RoundController::class, 'cancel'])->middleware('permission:rounds.manage')->name('waitlists.cancel');

            // 教室与排课冲突
            Route::get('rooms', [RoomController::class, 'index'])->middleware('permission:rooms.manage')->name('rooms.index');
            Route::post('rooms', [RoomController::class, 'store'])->middleware('permission:rooms.manage')->name('rooms.store');
            Route::put('rooms/{room}', [RoomController::class, 'update'])->middleware('permission:rooms.manage')->name('rooms.update');
            Route::delete('rooms/{room}', [RoomController::class, 'destroy'])->middleware('permission:rooms.manage')->name('rooms.destroy');

            // 开课审批
            Route::get('approvals', [ApprovalController::class, 'index'])->middleware('permission:approvals.manage')->name('approvals.index');
            Route::post('approvals/{offering}/approve', [ApprovalController::class, 'approve'])->middleware('permission:approvals.manage')->name('approvals.approve');
            Route::post('approvals/{offering}/reject', [ApprovalController::class, 'reject'])->middleware('permission:approvals.manage')->name('approvals.reject');

            // 调课 / 停课
            Route::get('changes', [AdminChangeController::class, 'index'])->middleware('permission:approvals.manage')->name('changes.index');
            Route::post('changes/{changeRequest}/approve', [AdminChangeController::class, 'approve'])->middleware('permission:approvals.manage')->name('changes.approve');
            Route::post('changes/{changeRequest}/reject', [AdminChangeController::class, 'reject'])->middleware('permission:approvals.manage')->name('changes.reject');

            // 考试安排
            Route::get('exams', [AdminExamController::class, 'index'])->middleware('permission:exams.manage')->name('exams.index');
            Route::post('exams', [AdminExamController::class, 'store'])->middleware('permission:exams.manage')->name('exams.store');
            Route::delete('exams/{exam}', [AdminExamController::class, 'destroy'])->middleware('permission:exams.manage')->name('exams.destroy');

            // 成绩复核 / 缓考免修
            Route::get('appeals', [AdminAppealController::class, 'index'])->middleware('permission:grades.publish')->name('appeals.index');
            Route::post('appeals/{appeal}/resolve', [AdminAppealController::class, 'resolveAppeal'])->middleware('permission:grades.publish')->name('appeals.resolve');
            Route::post('score-requests/{scoreRequest}/resolve', [AdminAppealController::class, 'resolveRequest'])->middleware('permission:grades.publish')->name('score-requests.resolve');

            // 绩点规则
            Route::get('gpa', [GpaRuleController::class, 'index'])->middleware('permission:grades.publish')->name('gpa.index');
            Route::post('gpa', [GpaRuleController::class, 'store'])->middleware('permission:grades.publish')->name('gpa.store');
            Route::post('gpa/{gpaRule}/toggle', [GpaRuleController::class, 'toggle'])->middleware('permission:grades.publish')->name('gpa.toggle');

            // 评教
            Route::get('evaluations', [EvaluationAdminController::class, 'index'])->middleware('permission:evaluations.view')->name('evaluations.index');
            Route::post('evaluations/windows', [EvaluationAdminController::class, 'storeWindow'])->middleware('permission:evaluations.view')->name('evaluations.windows.store');
            Route::post('evaluations/windows/{window}/toggle', [EvaluationAdminController::class, 'toggleWindow'])->middleware('permission:evaluations.view')->name('evaluations.windows.toggle');

            // 学业预警
            Route::get('warnings', [WarningController::class, 'index'])->middleware('permission:warnings.manage')->name('warnings.index');
            Route::post('warnings/scan/{semester}', [WarningController::class, 'scan'])->middleware('permission:warnings.manage')->name('warnings.scan');
            Route::post('warnings/{warning}/resolve', [WarningController::class, 'resolve'])->middleware('permission:warnings.manage')->name('warnings.resolve');

            // 工作量
            Route::get('workload', [WorkloadController::class, 'index'])->middleware('permission:stats.view')->name('workload.index');

            // 消息中心
            Route::get('messages', [AdminMessageController::class, 'index'])->middleware('permission:messages.send')->name('messages.index');
            Route::post('messages', [AdminMessageController::class, 'send'])->middleware('permission:messages.send')->name('messages.send');

            // API Token
            Route::get('tokens', [ApiTokenController::class, 'index'])->middleware('permission:api.manage')->name('tokens.index');
            Route::post('tokens', [ApiTokenController::class, 'store'])->middleware('permission:api.manage')->name('tokens.store');
            Route::delete('tokens/{token}', [ApiTokenController::class, 'destroy'])->middleware('permission:api.manage')->name('tokens.destroy');
        });

        // ---------- 教师 ----------
        Route::prefix('teacher')->name('teacher.')->middleware('role:teacher')->group(function () {
            Route::get('/', [DashboardController::class, 'teacher'])->name('dashboard');
            Route::get('courses/{course}/scores', [TeacherScoreController::class, 'index'])->name('scores.index');
            Route::put('courses/{course}/scores/{enrollment}', [TeacherScoreController::class, 'update'])->name('scores.update');
            Route::post('courses/{course}/scores/bulk', [TeacherScoreController::class, 'bulk'])->name('scores.bulk');
            Route::post('courses/{course}/scores/import', [TeacherScoreController::class, 'import'])->name('scores.import');
            Route::post('courses/{course}/scores/submit', [TeacherScoreController::class, 'submit'])->name('scores.submit');

            // 调课申请 / 监考 / 工作量
            Route::get('changes', [TeacherChangeController::class, 'index'])->name('changes.index');
            Route::post('changes', [TeacherChangeController::class, 'store'])->name('changes.store');
            Route::get('exams', [TeacherDutyController::class, 'exams'])->name('exams.index');
            Route::get('workload', [TeacherDutyController::class, 'workload'])->name('workload.index');
        });

        // ---------- 学生 ----------
        Route::prefix('student')->name('student.')->middleware('role:student')->group(function () {
            Route::get('/', [DashboardController::class, 'student'])->name('dashboard');
            Route::get('scores', [StudentScoreController::class, 'index'])->name('scores.index');
            Route::get('courses', [StudentScoreController::class, 'courses'])->name('courses.index');
            Route::post('courses/{course}/enroll', [StudentScoreController::class, 'enroll'])->name('courses.enroll');
            Route::delete('courses/{course}/unenroll', [StudentScoreController::class, 'unenroll'])->name('courses.unenroll');

            // 学籍异动 / 成绩复核 / 评教 / 消息
            Route::get('status', [StudentStatusController::class, 'index'])->name('status.index');
            Route::post('status', [StudentStatusController::class, 'store'])->name('status.store');
            Route::get('appeals', [StudentAppealController::class, 'index'])->name('appeals.index');
            Route::post('appeals', [StudentAppealController::class, 'store'])->name('appeals.store');
            Route::post('score-requests', [StudentAppealController::class, 'storeRequest'])->name('score-requests.store');
            Route::get('evaluations', [StudentEvaluationController::class, 'index'])->name('evaluations.index');
            Route::post('evaluations/{offering}', [StudentEvaluationController::class, 'store'])->name('evaluations.store');
            Route::get('messages', [StudentMessageController::class, 'index'])->name('messages.index');
            Route::post('messages/{message}/read', [StudentMessageController::class, 'read'])->name('messages.read');
            Route::post('messages/read-all', [StudentMessageController::class, 'readAll'])->name('messages.read-all');
            Route::post('messages/subscribe', [StudentMessageController::class, 'subscribe'])->name('messages.subscribe');
            Route::get('transcript-code', [VerifyController::class, 'mine'])->name('transcript-code');
        });
    });
});
