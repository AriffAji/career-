<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class KgbManualScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // akses dijaga middleware auth
    }

    public function rules(): array
    {
        return [
            'planned_tmt' => ['required', 'date', 'after:1990-01-01', 'before:2100-01-01'],
            'note' => ['nullable', 'string', 'max:500'],
            'verified' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'planned_tmt.required' => 'Tanggal jadwal KGB wajib diisi.',
            'planned_tmt.date' => 'Tanggal jadwal KGB tidak valid.',
        ];
    }
}
