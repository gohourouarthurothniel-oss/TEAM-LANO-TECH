<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $maxOnsetDaysAgo = 30;

        return [
            'locality_id'     => ['required', 'integer', Rule::exists('localities', 'id')->where('is_active', 1)],
            'syndrome_id'     => ['required', 'integer', Rule::exists('syndromes', 'id')->where('is_active', 1)],
            'onset_date'      => ['required', 'date', 'before_or_equal:today', 'after_or_equal:-' . $maxOnsetDaysAgo . ' days'],
            'age_group'       => ['required', Rule::in(['0-4', '5-14', '15-49', '50-64', '65+'])],
            'sex'             => ['required', Rule::in(['F', 'M'])],
            'household_count' => ['required', 'integer', 'between:1,50'],
        ];
    }
}