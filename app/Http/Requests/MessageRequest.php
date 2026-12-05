<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title'        => ['required', 'string', 'min:3', 'max:150'],
            'body'         => ['required', 'string', 'min:5', 'max:3000'],
            'syndrome_id'  => ['nullable', 'integer', Rule::exists('syndromes', 'id')],
            'alert_id'     => ['nullable', 'integer', Rule::exists('alerts', 'id')],
            'localities'   => ['required', 'array', 'min:1'],
            'localities.*' => ['integer', Rule::exists('localities', 'id')],
        ];
    }
}