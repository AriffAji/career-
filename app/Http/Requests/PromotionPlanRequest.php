<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PromotionPlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // akses dijaga middleware auth
    }

    public function rules(): array
    {
        return [
            'planned_tmt' => ['required', 'date', 'after:1990-01-01', 'before:2100-01-01'],
            'target_rank_name' => ['nullable', 'string', 'max:100'],
            'target_grade' => ['nullable', 'regex:/^\s*(I|II|III|IV)\s*\/\s*[a-eA-E]\s*$/i'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'planned_tmt.required' => 'TMT rencana wajib diisi.',
            'target_grade.regex' => 'Golongan ruang tujuan harus seperti III/b atau IV/a.',
        ];
    }
}
