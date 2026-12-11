<?php

namespace App\Http\Requests;

use App\Models\Employee;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Buang spasi agar NIP yang ditempel dengan spasi tetap valid.
        if ($this->has('nip')) {
            $this->merge(['nip' => preg_replace('/\s+/', '', (string) $this->input('nip'))]);
        }
    }

    public function rules(): array
    {
        return [
            'nip' => ['required', 'digits:18', 'unique:employees,nip'],
            'full_name' => ['required', 'string', 'max:200'],
            'birth_place' => ['nullable', 'string', 'max:100'],
            'birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'gender' => ['nullable', Rule::in(array_keys(Employee::GENDERS))],
            'cpns_tmt' => ['nullable', 'date'],
            'pns_tmt' => ['nullable', 'date', 'after_or_equal:cpns_tmt'],
            'rank_name' => ['nullable', 'string', 'max:100'],
            'grade' => ['nullable', 'string', 'max:10'],
            'rank_tmt' => ['nullable', 'date', 'required_with:grade'],
            'service_years' => ['nullable', 'integer', 'between:0,60'],
            'service_months' => ['nullable', 'integer', 'between:0,11'],
            'organizational_unit_id' => ['nullable', 'integer', 'exists:organizational_units,id'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'position_name' => ['nullable', 'string', 'max:150'],
            'position_level' => ['nullable', 'string', 'max:50'],
            'employment_status' => ['nullable', Rule::in(array_keys(Employee::STATUSES))],
            'employment_type' => ['nullable', Rule::in(array_keys(Employee::TYPES))],
            'retirement_date' => ['nullable', 'date'],
        ];
    }

    public function attributes(): array
    {
        return [
            'nip' => 'NIP',
            'full_name' => 'nama lengkap',
            'birth_date' => 'tanggal lahir',
            'gender' => 'jenis kelamin',
            'cpns_tmt' => 'TMT CPNS',
            'pns_tmt' => 'TMT PNS',
            'rank_tmt' => 'TMT pangkat',
            'grade' => 'golongan ruang',
            'employment_status' => 'status pegawai',
            'employment_type' => 'jenis pegawai',
            'retirement_date' => 'tanggal pensiun',
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'digits' => ':attribute harus terdiri dari :digits digit angka.',
            'unique' => ':attribute sudah terdaftar.',
            'date' => ':attribute bukan tanggal yang valid.',
            'before_or_equal' => ':attribute tidak boleh melebihi hari ini.',
            'after_or_equal' => ':attribute tidak boleh lebih awal dari TMT CPNS.',
            'required_with' => ':attribute wajib diisi jika golongan ruang diisi.',
            'exists' => ':attribute tidak ditemukan.',
            'in' => ':attribute tidak valid.',
            'max' => ':attribute terlalu panjang.',
            'integer' => ':attribute harus berupa angka.',
            'between' => ':attribute di luar rentang yang diizinkan.',
        ];
    }
}
