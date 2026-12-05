<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ParamsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'min_cases'   => ['required', 'integer', 'min:1', 'max:500'],
            'multiplier'  => ['required', 'numeric', 'min:0.5', 'max:20'],
            'window_days' => ['required', 'integer', 'min:1', 'max:30'],
            'ref_weeks'   => ['required', 'integer', 'min:1', 'max:12'],
        ];
    }
}