<?php

use App\Http\Controllers\Api\ApiController;
use Illuminate\Support\Facades\Route;

/*
| 对外 API（给小程序 / 自助打印终端 / 第三方系统复用）
| 鉴权：请求头 X-Api-Token，abilities 控制读范围
*/
Route::prefix('v1')->group(function () {
    Route::get('/me', [ApiController::class, 'me'])->middleware('api.token:*');

    Route::get('/semester', [ApiController::class, 'semester'])->middleware('api.token:read');
    Route::get('/courses', [ApiController::class, 'courses'])->middleware('api.token:read');
    Route::get('/scores', [ApiController::class, 'scores'])->middleware('api.token:read');
    Route::get('/timetable', [ApiController::class, 'timetable'])->middleware('api.token:read');
    Route::get('/graduation', [ApiController::class, 'graduation'])->middleware('api.token:read');
    Route::get('/students/{studentNo}/scores', [ApiController::class, 'studentScores'])->middleware('api.token:read.all');
});
