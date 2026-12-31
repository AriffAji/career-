<?php

namespace App\Http\Requests;

use App\Services\ReportService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->mergeIfMissing(['year' => now()->year]);
    }

    public function rules(): array
    {
        return [
            'year' => ['required', 'integer', 'between:2000,2100'],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'type' => ['nullable', Rule::in(ReportService::TYPES)],
            'category' => ['nullable', Rule::in(array_keys(ReportService::CATEGORIES))],
            'department' => ['nullable', 'integer'],
        ];
    }
}
