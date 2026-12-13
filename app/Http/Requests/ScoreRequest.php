<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ScoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'usual_score' => ['nullable', 'numeric', 'between:0,100'],
            'midterm_score' => ['nullable', 'numeric', 'between:0,100'],
            'lab_score' => ['nullable', 'numeric', 'between:0,100'],
            'final_score' => ['nullable', 'numeric', 'between:0,100'],
        ];
    }

    public function messages(): array
    {
        // 交给 lang/zh_CN/validation.php 统一生成中文文案，
        // 字段名由 attributes 映射（平时成绩 / 期中成绩 / 实验成绩 / 期末成绩）
        return [];
    }
}
