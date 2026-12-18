<?php

namespace App\Http\Requests;

use App\Models\Course;
use App\Models\Enrollment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        $courseId = $this->route('course')?->id;

        return [
            'name' => [
                'required', 'string', 'max:100',
                Rule::unique('courses', 'name')->ignore($courseId)->whereNull('deleted_at'),
            ],
            'code' => [
                'nullable', 'string', 'max:32',
                Rule::unique('courses', 'code')->ignore($courseId)->whereNull('deleted_at'),
            ],
            'credit' => ['nullable', 'numeric', 'between:0.5,20'],
            'teacher_id' => ['nullable', 'integer', 'exists:users,id'],
            'description' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => '课程名称不能为空',
            'name.unique' => '已经有同名课程了',
            'code.unique' => '课程代码已被占用',
            'credit.between' => '学分应在 0.5 到 20 之间',
            'teacher_id.exists' => '选择的授课教师不存在',
        ];
    }

    /** 授课人必须真的是教师角色 */
    public function after(): array
    {
        return [
            function ($validator) {
                $teacherId = $this->input('teacher_id');
                if (! $teacherId) {
                    return;
                }
                $isTeacher = \App\Models\User::where('id', $teacherId)
                    ->whereHas('role', fn ($q) => $q->where('slug', 'teacher'))
                    ->exists();
                if (! $isTeacher) {
                    $validator->errors()->add('teacher_id', '所选用户不是教师');
                }
            },
        ];
    }
}
