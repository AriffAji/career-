<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FunctionalPositionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'new_position_name' => ['required', 'string', 'max:150'],
            'new_position_level' => ['nullable', 'string', 'max:100'],
            'effective_tmt' => ['nullable', 'date_format:Y-m-d'],
            'sk_number' => ['nullable', 'string', 'max:100'],
            'sk_date' => ['nullable', 'date_format:Y-m-d'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
