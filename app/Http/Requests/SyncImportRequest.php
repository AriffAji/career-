<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SyncImportRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'confirm' => ['accepted'],
            'create_units' => ['nullable', 'array'],
            'create_units.*' => ['string', 'max:150'],
            'create_departments' => ['nullable', 'array'],
            'create_departments.*' => ['string', 'max:150'],
        ];
    }

    public function messages(): array
    {
        return ['confirm.accepted' => 'Centang pernyataan konfirmasi terlebih dahulu.'];
    }
}
