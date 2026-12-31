<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PromotionFinalizeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['file' => ['required', 'file', 'mimes:pdf,docx,jpg,jpeg,png', 'max:10240']];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'Pilih file SK.',
            'file.mimes' => 'File harus PDF, DOCX, JPG, JPEG, atau PNG.',
            'file.max' => 'Ukuran file maksimal 10 MB.',
        ];
    }
}
