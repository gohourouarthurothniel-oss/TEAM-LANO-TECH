<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DecisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'action'  => ['required', 'string', Rule::in(['valider', 'rejeter', 'cloturer'])],
            'comment' => ['required', 'string', 'min:3', 'max:1000'],
        ];
    }
}