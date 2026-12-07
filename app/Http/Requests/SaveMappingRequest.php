<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SaveMappingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = ['mapping' => ['required', 'array']];

        foreach (config('employee_import.fields') as $key => $field) {
            $rules["mapping.$key"] = $field['required']
                ? ['required', 'integer', 'min:0']
                : ['nullable', 'integer', 'min:0'];
        }

        return $rules;
    }

    public function messages(): array
    {
        $messages = [];
        foreach (config('employee_import.fields') as $key => $field) {
            if ($field['required']) {
                $messages["mapping.$key.required"] = "Kolom {$field['label']} wajib dipetakan.";
            }
        }

        return $messages;
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $used = array_filter((array) $this->input('mapping', []), fn ($v) => $v !== null && $v !== '');

            if (count($used) !== count(array_unique($used))) {
                $validator->errors()->add('mapping', 'Satu kolom Excel hanya boleh dipakai untuk satu kolom database.');
            }
        }];
    }

    /** Mapping bersih: semua kunci terisi, nilai int atau null. */
    public function mappingData(): array
    {
        $input = (array) $this->validated('mapping');
        $result = [];
        foreach (array_keys(config('employee_import.fields')) as $key) {
            $value = $input[$key] ?? null;
            $result[$key] = ($value === null || $value === '') ? null : (int) $value;
        }

        return $result;
    }
}
