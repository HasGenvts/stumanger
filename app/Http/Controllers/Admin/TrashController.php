<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TrashController extends Controller
{
    public function index(): View
    {
        return view('admin.trash.index', [
            'courses' => Course::onlyTrashed()->with('teacher')->latest('deleted_at')->get(),
            'users' => User::onlyTrashed()->with('role')->latest('deleted_at')->get(),
        ]);
    }

    public function restore(string $type, int $id): RedirectResponse
    {
        [$model, $label] = $this->resolve($type, $id);

        $model->restore();

        Audit::record('course.restored', $model, '从回收站恢复：' . ($model->name ?? $model->username));

        return back()->with('status', '已恢复「' . ($model->name ?? $model->username) . '」');
    }

    public function purge(string $type, int $id): RedirectResponse
    {
        [$model, $label] = $this->resolve($type, $id);

        // 学生账号彻底删除时，选课与成绩一起清掉（SQLite 没外键，手动兜底）
        if ($model instanceof User) {
            $model->enrollments()->delete();
        }

        if ($model instanceof Course) {
            foreach ($model->offerings as $offering) {
                $offering->delete();
            }
        }

        $name = $model->name ?? $model->username;
        $model->forceDelete();

        Audit::record('course.deleted', null, '回收站彻底删除：' . $name . '（' . $label . '）');

        return back()->with('status', '「' . $name . '」已彻底删除，不可恢复');
    }

    /** @return array{0:Course|User,1:string} */
    private function resolve(string $type, int $id): array
    {
        abort_unless(in_array($type, ['course', 'user'], true), 404);

        $model = $type === 'course'
            ? Course::onlyTrashed()->findOrFail($id)
            : User::onlyTrashed()->findOrFail($id);

        return [$model, $type === 'course' ? '课程' : '账号'];
    }
}
