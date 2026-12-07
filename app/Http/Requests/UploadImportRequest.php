<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UploadImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'extensions:xlsx,xls,csv',
                'max:'.config('employee_import.max_file_kb')],
            'header_row' => ['nullable', 'integer', 'between:1,50'],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'Pilih file Excel terlebih dahulu.',
            'file.mimes' => 'File harus berformat .xlsx, .xls, atau .csv.',
            'file.extensions' => 'File harus berformat .xlsx, .xls, atau .csv.',
            'file.max' => 'Ukuran file maksimal '.(config('employee_import.max_file_kb') / 1024).' MB.',
            'file.uploaded' => 'File gagal diunggah. Periksa batas upload_max_filesize di php.ini.',
            'header_row.between' => 'Baris header harus antara 1 dan 50.',
        ];
    }
}
