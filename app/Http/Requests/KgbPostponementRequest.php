<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class KgbPostponementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // akses dijaga middleware auth
    }

    public function rules(): array
    {
        $record = $this->route('record');

        return [
            'postponed_tmt' => ['required', 'date', 'after:'.$record->planned_tmt->toDateString()],
            'decision_date' => ['required', 'date'],
            'decision_number' => ['nullable', 'string', 'max:100'],
            'reason' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'file' => ['nullable', 'file', 'mimes:pdf,docx,jpg,jpeg,png', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'postponed_tmt.required' => 'TMT hasil penundaan wajib diisi.',
            'postponed_tmt.after' => 'TMT hasil penundaan harus setelah jadwal KGB awal.',
            'decision_date.required' => 'Tanggal keputusan penundaan wajib diisi.',
            'file.mimes' => 'File harus berformat PDF, DOCX, JPG, JPEG, atau PNG.',
            'file.max' => 'Ukuran file maksimal 10 MB.',
        ];
    }
}
