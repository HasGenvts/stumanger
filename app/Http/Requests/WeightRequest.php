<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class WeightRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        return [
            'usual' => ['required', 'numeric', 'between:0,1'],
            'midterm' => ['required', 'numeric', 'between:0,1'],
            'lab' => ['required', 'numeric', 'between:0,1'],
            'final' => ['required', 'numeric', 'between:0,1'],
        ];
    }

    /** 四项权重之和必须等于 1 */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }
                $sum = (float) $this->input('usual')
                    + (float) $this->input('midterm')
                    + (float) $this->input('lab')
                    + (float) $this->input('final');

                if (abs($sum - 1.0) > 0.001) {
                    $validator->errors()->add('usual', '四项权重之和必须等于 1，当前为 ' . round($sum, 2));
                }
            },
        ];
    }
}
