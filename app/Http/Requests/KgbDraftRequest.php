<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class KgbDraftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // akses dijaga middleware auth
    }

    public function rules(): array
    {
        return ['template_id' => ['required', 'integer', 'exists:document_templates,id']];
    }

    public function messages(): array
    {
        return ['template_id.required' => 'Pilih template terlebih dahulu.'];
    }
}
