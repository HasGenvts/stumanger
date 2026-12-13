<?php

use App\Http\Controllers\Admin\CourseController as AdminCourseController;
use App\Http\Controllers\Admin\ScoreController as AdminScoreController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Student\ScoreController as StudentScoreController;
use App\Http\Controllers\Teacher\ScoreController as TeacherScoreController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

// ---------- 游客 ----------
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// ---------- 已登录 ----------
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // 管理员
    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () {
        Route::get('/', [DashboardController::class, 'admin'])->name('dashboard');
        Route::resource('courses', AdminCourseController::class)->except(['show']);
        Route::get('courses/{course}/weights', [AdminScoreController::class, 'editWeights'])->name('weights.edit');
        Route::put('courses/{course}/weights', [AdminScoreController::class, 'updateWeights'])->name('weights.update');
        Route::get('scores', [AdminScoreController::class, 'index'])->name('scores.index');
        Route::get('scores/{enrollment}/edit', [AdminScoreController::class, 'edit'])->name('scores.edit');
        Route::put('scores/{enrollment}', [AdminScoreController::class, 'update'])->name('scores.update');
    });

    // 教师
    Route::prefix('teacher')->name('teacher.')->middleware('role:teacher')->group(function () {
        Route::get('/', [DashboardController::class, 'teacher'])->name('dashboard');
        Route::get('courses/{course}/scores', [TeacherScoreController::class, 'index'])->name('scores.index');
        Route::put('courses/{course}/scores/{enrollment}', [TeacherScoreController::class, 'update'])->name('scores.update');
    });

    // 学生
    Route::prefix('student')->name('student.')->middleware('role:student')->group(function () {
        Route::get('/', [DashboardController::class, 'student'])->name('dashboard');
        Route::get('scores', [StudentScoreController::class, 'index'])->name('scores.index');
        Route::get('courses', [StudentScoreController::class, 'courses'])->name('courses.index');
        Route::post('courses/{course}/enroll', [StudentScoreController::class, 'enroll'])->name('courses.enroll');
        Route::delete('courses/{course}/unenroll', [StudentScoreController::class, 'unenroll'])->name('courses.unenroll');
    });
});
