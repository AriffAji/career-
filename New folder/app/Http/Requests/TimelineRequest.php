<?php

namespace App\Http\Requests;

use App\Models\EmployeeCareerEvent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TimelineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category' => ['nullable', Rule::in(array_keys(EmployeeCareerEvent::CATEGORIES))],
            'year' => ['nullable', 'integer', 'between:1950,2100'],
            'order' => ['nullable', Rule::in(['asc', 'desc'])],
        ];
    }
}
