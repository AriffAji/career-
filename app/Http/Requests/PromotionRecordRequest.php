<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PromotionRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'planned_tmt' => ['required', 'date_format:Y-m-d'],
            'new_rank_name' => ['nullable', 'string', 'max:100'],
            'new_grade' => ['nullable', 'regex:/^\s*(I|II|III|IV)\s*\/\s*[a-e]\s*$/i'],
            'effective_tmt' => ['nullable', 'date_format:Y-m-d'],
            'sk_number' => ['nullable', 'string', 'max:100'],
            'sk_date' => ['nullable', 'date_format:Y-m-d'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return ['new_grade.regex' => 'Golongan ruang harus seperti III/b atau IV/a.'];
    }
}
