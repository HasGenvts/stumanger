<?php

namespace App\Http\Controllers;

use App\Models\Semester;
use App\Models\User;
use App\Services\GraduationService;
use App\Services\TranscriptService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** 公开成绩单验真（无需登录，供用人单位扫码核验） */
class VerifyController extends Controller
{
    public function show(Request $request, TranscriptService $service, GraduationService $graduation): View
    {
        $code = $request->query('code');
        $record = $code ? $service->verify($code) : null;
        $progress = null;

        if ($record?->user) {
            $progress = $graduation->progress($record->user);
        }

        return view('verify', [
            'code' => $code,
            'record' => $record,
            'student' => $record?->user,
            'progress' => $progress,
            'semester' => Semester::current(),
        ]);
    }

    /** 学生自己查看验真码 */
    public function mine(Request $request, TranscriptService $service): View
    {
        $user = $request->user();
        $record = $service->issue($user);

        return view('verify', [
            'code' => $record->code,
            'record' => $record,
            'student' => $user,
            'progress' => (new GraduationService)->progress($user),
            'semester' => Semester::current(),
            'self' => true,
        ]);
    }
}
