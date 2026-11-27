<?php

namespace App\Http\Requests\Emis;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMutasiKeluarRequest extends FormRequest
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
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'alasan' => [
                'required',
                Rule::in([
                    'Mutasi / Pindah Sekolah',
                    'Lulus',
                    'Mengundurkan Diri',
                    'Putus Sekolah',
                    'Wafat',
                ]),
            ],
            'tgl_keluar' => ['nullable', 'date'],
            'no_surat' => ['nullable', 'string', 'max:60'],
            'sekolah_tujuan' => ['nullable', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'student_id.required' => 'Pilih siswa aktif yang akan dimutasi terlebih dahulu.',
            'student_id.exists' => 'Data siswa yang dipilih tidak ditemukan.',
            'alasan.required' => 'Alasan keluar wajib dipilih.',
        ];
    }
}