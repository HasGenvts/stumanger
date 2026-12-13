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
        return [
            '*.numeric' => '成绩必须是数字',
            '*.between' => '成绩必须在 0 到 100 之间',
        ];
    }
}
