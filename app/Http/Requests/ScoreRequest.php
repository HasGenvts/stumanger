<?php

namespace App\Http\Requests;

use App\Models\Enrollment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            'score_note' => ['nullable', Rule::in(array_keys(Enrollment::scoreNotes()))],
            'attempt_type' => ['nullable', Rule::in(array_keys(Enrollment::attemptTypes()))],
            'reason' => ['nullable', 'string', 'max:200'],
        ];
    }

    public function messages(): array
    {
        // 交给 lang/zh_CN/validation.php 统一生成中文文案
        return [];
    }
}
