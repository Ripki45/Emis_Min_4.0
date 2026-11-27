<?php

namespace App\Http\Requests\Emis;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BatchRombelRequest extends FormRequest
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
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['integer', 'exists:students,id'],
            'target' => ['required', 'string', 'max:40'],
            'new_tingkat' => [
                'nullable',
                'required_if:target,UPDATE_TINGKAT_BATCH',
                Rule::in(['1', '2', '3', '4', '5', '6']),
            ],
            'tgl_lulus' => ['nullable', 'date'],
            'ket_lulus' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'student_ids.required' => 'Pilih minimal satu siswa terlebih dahulu.',
            'student_ids.min' => 'Pilih minimal satu siswa terlebih dahulu.',
            'target.required' => 'Pilih rombel tujuan atau aksi kenaikan terlebih dahulu.',
            'new_tingkat.required_if' => 'Pilih tingkat kelas MI baru untuk proses naik tingkat.',
        ];
    }
}