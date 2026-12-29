<?php

namespace App\Http\Requests;

use App\Enums\KgbStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KgbIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // akses dijaga middleware auth
    }

    public function rules(): array
    {
        return [
            'tab' => ['nullable', Rule::in(['jadwal', 'perlu_data'])],
            'q' => ['nullable', 'string', 'max:100'],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'integer', 'between:2000,2100'],
            'department' => ['nullable', 'integer', 'exists:departments,id'],
            'status' => ['nullable', Rule::in(array_map(fn ($s) => $s->value, KgbStatus::cases()))],
        ];
    }
}
