<?php

namespace App\Http\Requests\Emis;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveGuruRequest extends FormRequest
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
        $guru = $this->route('guru');

        return [
            // Tab 1: Identitas Pribadi
            'gelar_depan' => ['nullable', 'string', 'max:30'],
            'nama' => ['required', 'string', 'max:255'],
            'gelar_belakang' => ['nullable', 'string', 'max:50'],
            'nik' => [
                'required',
                'digits:16',
                Rule::unique('gurus', 'nik')->ignore($guru),
            ],
            'no_kk' => ['nullable', 'string', 'max:16'],
            'jk' => ['required', Rule::in(['L', 'P'])],
            'agama' => ['nullable', 'string', 'max:30'],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tgl_lahir' => ['nullable', 'date'],
            'nama_ibu' => ['nullable', 'string', 'max:255'],
            'status_nikah' => ['nullable', 'string', 'max:30'],
            'hp' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'alamat' => ['nullable', 'string', 'max:1000'],

            // Tab 2: Registrasi & Kepegawaian EMIS
            'pegid' => ['nullable', 'string', 'max:30'],
            'npk' => ['nullable', 'string', 'max:30'],
            'nuptk' => ['nullable', 'string', 'max:20'],
            'nip' => ['nullable', 'string', 'max:25'],
            'status_pegawai' => ['required', 'string', 'max:50'],
            'jenis_ptk' => ['required', 'string', 'max:60'],
            'golongan' => ['nullable', 'string', 'max:30'],
            'tmt_awal' => ['nullable', 'date'],
            'tmt_madrasah' => ['nullable', 'date'],
            'inpassing' => ['nullable', 'string', 'max:20'],
            'status_aktif' => ['required', 'string', 'max:30'],
            'no_sk' => ['nullable', 'string', 'max:255'],

            // Tab 3: Pendidikan & Sertifikasi
            'pendidikan' => ['required', 'string', 'max:30'],
            'prodi' => ['nullable', 'string', 'max:255'],
            'kampus' => ['nullable', 'string', 'max:255'],
            'tahun_lulus' => ['nullable', 'string', 'max:4'],
            'status_sertifikasi' => ['required', 'string', 'max:30'],
            'nrg' => ['nullable', 'string', 'max:30'],
            'no_serdik' => ['nullable', 'string', 'max:50'],
            'mapel_sertifikasi' => ['nullable', 'string', 'max:255'],
            'tahun_sertifikasi' => ['nullable', 'string', 'max:4'],

            // Tab 4: Penugasan & JTM
            'satminkal' => ['nullable', 'string', 'max:40'],
            'mapel_utama' => ['nullable', 'string', 'max:255'],
            'jtm' => ['nullable', 'integer', 'min:0', 'max:60'],
            'tugas_tambahan' => ['nullable', 'string', 'max:255'],
            'rekening' => ['nullable', 'string', 'max:255'],
            'npwp' => ['nullable', 'string', 'max:40'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama lengkap GTK wajib diisi.',
            'nik.required' => 'NIK GTK wajib diisi.',
            'nik.digits' => 'NIK GTK harus tepat 16 digit angka.',
            'nik.unique' => 'NIK GTK tersebut sudah terdaftar di sistem.',
        ];
    }
}