<?php

namespace App\Http\Requests\Emis;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveStudentRequest extends FormRequest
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
        $student = $this->route('student');

        return [
            // Step 1: Identitas & Foto
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_foto' => ['nullable', 'boolean'],
            'nis_lokal' => ['nullable', 'string', 'max:30'],
            'nisn' => [
                'required',
                'digits:10',
                Rule::unique('students', 'nisn')->ignore($student),
            ],
            'nik' => [
                'required',
                'digits:16',
                Rule::unique('students', 'nik')->ignore($student),
            ],
            'no_kk' => ['nullable', 'string', 'max:16'],
            'nama' => ['required', 'string', 'max:255'],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tgl_lahir' => ['nullable', 'date'],
            'jk' => ['required', Rule::in(['L', 'P'])],
            'agama' => ['nullable', 'string', 'max:30'],
            'kewarganegaraan' => ['nullable', 'string', 'max:10'],
            'anak_ke' => ['nullable', 'integer', 'min:1', 'max:30'],
            'jml_saudara' => ['nullable', 'integer', 'min:0', 'max:30'],
            'hp_siswa' => ['nullable', 'string', 'max:30'],
            'hobi' => ['nullable', 'string', 'max:255'],
            'cita_cita' => ['nullable', 'string', 'max:255'],

            // Step 2: Rombel MI & Asal RA/TK
            'tingkat' => ['required', Rule::in(['1', '2', '3', '4', '5', '6'])],
            'rombel' => ['required', 'string', 'max:20'],
            'rombel_masuk' => ['nullable', 'string', 'max:20'],
            'status_siswa' => ['required', Rule::in(['Aktif', 'Lulus', 'Mutasi Keluar', 'Putus Sekolah'])],
            'tgl_masuk' => ['nullable', 'date'],
            'jenis_pendaftaran' => ['required', 'string', 'max:30'],
            'asal_sekolah' => ['nullable', 'string', 'max:255'],
            'npsn_asal' => ['nullable', 'string', 'max:20'],
            'no_ijazah_asal' => ['nullable', 'string', 'max:60'],
            'no_un_sebelumnya' => ['nullable', 'string', 'max:60'],

            // Step 3: Alamat & Pesantren
            'tempat_tinggal' => ['nullable', 'string', 'max:50'],
            'nsp_pesantren' => ['nullable', 'string', 'max:30'],
            'nama_pondok' => ['nullable', 'string', 'max:255'],
            'alamat_jalan' => ['nullable', 'string', 'max:255'],
            'rt' => ['nullable', 'string', 'max:10'],
            'rw' => ['nullable', 'string', 'max:10'],
            'desa' => ['nullable', 'string', 'max:100'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
            'kabupaten' => ['nullable', 'string', 'max:100'],
            'provinsi' => ['nullable', 'string', 'max:100'],
            'kode_pos' => ['nullable', 'string', 'max:10'],
            'jarak' => ['nullable', 'string', 'max:60'],
            'transportasi' => ['nullable', 'string', 'max:60'],
            'waktu_tempuh' => ['nullable', 'string', 'max:60'],

            // Step 4: Orang Tua & Wali
            'ayah_nama' => ['nullable', 'string', 'max:255'],
            'ayah_status' => ['nullable', 'string', 'max:30'],
            'ayah_nik' => ['nullable', 'string', 'max:16'],
            'ayah_ttl' => ['nullable', 'string', 'max:100'],
            'ayah_pendidikan' => ['nullable', 'string', 'max:60'],
            'ayah_pekerjaan' => ['nullable', 'string', 'max:80'],
            'ayah_penghasilan' => ['nullable', 'string', 'max:80'],
            'ibu_nama' => ['nullable', 'string', 'max:255'],
            'ibu_status' => ['nullable', 'string', 'max:30'],
            'ibu_nik' => ['nullable', 'string', 'max:16'],
            'ibu_ttl' => ['nullable', 'string', 'max:100'],
            'ibu_pendidikan' => ['nullable', 'string', 'max:60'],
            'ibu_pekerjaan' => ['nullable', 'string', 'max:80'],
            'ibu_penghasilan' => ['nullable', 'string', 'max:80'],
            'ortu_hp' => ['nullable', 'string', 'max:30'],
            'wali_nama' => ['nullable', 'string', 'max:255'],
            'wali_nik' => ['nullable', 'string', 'max:16'],
            'wali_pekerjaan' => ['nullable', 'string', 'max:80'],
            'wali_penghasilan' => ['nullable', 'string', 'max:80'],
            'wali_hubungan' => ['nullable', 'string', 'max:50'],
            'wali_hp' => ['nullable', 'string', 'max:30'],

            // Step 5: Bantuan & Kesehatan
            'status_pip' => ['nullable', Rule::in(['Ya', 'Tidak'])],
            'no_kip' => ['nullable', 'string', 'max:50'],
            'rek_pip' => ['nullable', 'string', 'max:80'],
            'nama_rek_pip' => ['nullable', 'string', 'max:255'],
            'status_pkh' => ['nullable', Rule::in(['Ya', 'Tidak'])],
            'no_pkh' => ['nullable', 'string', 'max:50'],
            'status_kks' => ['nullable', Rule::in(['Ya', 'Tidak'])],
            'no_kks' => ['nullable', 'string', 'max:50'],
            'tb' => ['nullable', 'integer', 'min:0', 'max:250'],
            'bb' => ['nullable', 'integer', 'min:0', 'max:200'],
            'lingkar_kepala' => ['nullable', 'integer', 'min:0', 'max:100'],
            'gol_darah' => ['nullable', 'string', 'max:15'],
            'disabilitas' => ['nullable', 'string', 'max:60'],

            // Step 6: Keluar & Ijazah MI
            'keluar_dari_madrasah' => ['nullable', 'string', 'max:50'],
            'tgl_keluar' => ['nullable', 'date'],
            'no_seri_ijazah_madrasah' => ['nullable', 'string', 'max:60'],
            'sekolah_tujuan' => ['nullable', 'string', 'max:255'],
            'keterangan_keluar' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama lengkap siswa wajib diisi (Tab 1).',
            'nisn.required' => 'NISN siswa wajib diisi (Tab 1).',
            'nisn.digits' => 'NISN harus tepat 10 digit angka (Tab 1).',
            'nisn.unique' => 'NISN tersebut sudah terdaftar pada siswa lain.',
            'nik.required' => 'NIK siswa wajib diisi (Tab 1).',
            'nik.digits' => 'NIK siswa harus tepat 16 digit angka (Tab 1).',
            'nik.unique' => 'NIK tersebut sudah terdaftar pada siswa lain.',
        ];
    }
}