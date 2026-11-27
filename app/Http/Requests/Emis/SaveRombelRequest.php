<?php

namespace App\Http\Requests\Emis;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveRombelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tingkat' => ['required', Rule::in(['1', '2', '3', '4', '5', '6'])],
            'nama' => ['required', 'string', 'max:15'],
            'wali_guru_id' => ['nullable', 'integer', 'exists:gurus,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tingkat.required' => 'Tingkat kelas MI wajib dipilih.',
            'nama.required' => 'Nama atau kode rombel wajib diisi (contoh: C atau 1-C).',
            'wali_guru_id.exists' => 'Data wali kelas yang dipilih tidak ditemukan.',
        ];
    }
}