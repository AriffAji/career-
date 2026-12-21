<?php

namespace App\Http\Requests;

use App\Models\EmployeeCareerEvent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TimelineFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // akses dijaga middleware auth
    }

    public function rules(): array
    {
        return [
            'category' => ['nullable', Rule::in(array_keys(EmployeeCareerEvent::CATEGORIES))],
            'year' => ['nullable', 'integer', 'between:1900,2100'],
            'order' => ['nullable', Rule::in(['asc', 'desc'])],
        ];
    }
}
