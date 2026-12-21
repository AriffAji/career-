<?php

namespace App\Http\Requests;

use App\Models\EmployeeDocument;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EmployeeDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // akses sudah dijaga middleware auth
    }

    public function rules(): array
    {
        $replacing = $this->routeIs('employees.documents.replace');

        return [
            'category' => [$replacing ? 'nullable' : 'required', Rule::in(array_keys(EmployeeDocument::CATEGORIES))],
            'title' => [$replacing ? 'nullable' : 'required', 'string', 'max:200'],
            'document_number' => ['nullable', 'string', 'max:100'],
            'document_date' => ['nullable', 'date'],
            'description' => ['nullable', 'string', 'max:1000'],
            'file' => ['required', 'file', 'mimes:pdf,docx,jpg,jpeg,png', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'Pilih file yang akan diunggah.',
            'file.mimes' => 'File harus berformat PDF, DOCX, JPG, JPEG, atau PNG.',
            'file.max' => 'Ukuran file maksimal 10 MB.',
            'category.required' => 'Pilih kategori dokumen.',
            'title.required' => 'Judul dokumen wajib diisi.',
        ];
    }
}
