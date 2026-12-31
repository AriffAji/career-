<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PositionNeedRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'department_id' => ['required', 'exists:departments,id'],
            'position_name' => ['required', 'string', 'max:150'],
            'position_level' => ['nullable', 'string', 'max:100'],
            'required_count' => ['required', 'integer', 'min:0', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:300'],
        ];
    }
}
