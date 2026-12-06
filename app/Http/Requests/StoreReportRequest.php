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

    /**
     * @return int[]
     */
    public function syndromeIds(): array
    {
        $ids = $this->input('syndromes', []);

        if (!is_array($ids) || $ids === []) {
            $ids = $this->filled('syndrome_id') ? [$this->input('syndrome_id')] : [];
        }

        return collect($ids)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    public function rules(): array
    {
        $maxOnsetDaysAgo = 30;

        return [
            // Le formulaire ASC force la localité côté serveur ; le citoyen
            // doit toujours en choisir une.
            'locality_id' => $this->user()?->role === 'asc'
                ? ['nullable', 'integer', Rule::exists('localities', 'id')->where('is_active', 1)]
                : ['required', 'integer', Rule::exists('localities', 'id')->where('is_active', 1)],

            // Multi-sélection P-O1. `syndrome_id` reste accepté pour la
            // compatibilité avec les anciens clients et les tests existants.
            'syndromes'   => ['required_without:syndrome_id', 'array', 'min:1'],
            'syndromes.*' => ['integer', Rule::exists('syndromes', 'id')->where('is_active', 1)],
            'syndrome_id' => ['required_without:syndromes', 'integer', Rule::exists('syndromes', 'id')->where('is_active', 1)],

            'onset_date'      => ['required', 'date', 'before_or_equal:today', 'after_or_equal:-' . $maxOnsetDaysAgo . ' days'],
            'age_group'       => ['required', Rule::in(['0-4', '5-14', '15-49', '50-64', '65+'])],
            'sex'             => ['required', Rule::in(['F', 'M'])],
            'household_count' => ['required', 'integer', 'between:1,50'],
        ];
    }
}
