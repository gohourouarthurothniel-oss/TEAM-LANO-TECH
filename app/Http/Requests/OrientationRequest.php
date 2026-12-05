<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class OrientationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'signs'   => ['nullable', 'array'],
            'signs.*' => ['string'],
        ];
    }
}