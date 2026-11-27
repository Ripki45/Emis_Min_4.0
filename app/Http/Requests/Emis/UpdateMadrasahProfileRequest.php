<?php

namespace App\Http\Requests\Emis;

use Illuminate\Foundation\Http\FormRequest;

class UpdateMadrasahProfileRequest extends FormRequest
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
            'nama_madrasah' => ['required', 'string', 'max:255'],
            'tahun_pelajaran' => ['required', 'string', 'max:100'],
            'nsm' => ['nullable', 'string', 'max:20'],
            'npsn' => ['nullable', 'string', 'max:20'],
            'kemenag_kab' => ['nullable', 'string', 'max:255'],
            'alamat' => ['nullable', 'string', 'max:1000'],
            'tempat_surat' => ['nullable', 'string', 'max:100'],
            'website' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'kepala_nama' => ['nullable', 'string', 'max:255'],
            'kepala_nip' => ['nullable', 'string', 'max:30'],
            'operator_nama' => ['nullable', 'string', 'max:255'],
            'operator_hp' => ['nullable', 'string', 'max:30'],
            'logo_kiri' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'logo_kanan' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'remove_logo_kiri' => ['nullable', 'boolean'],
            'remove_logo_kanan' => ['nullable', 'boolean'],
        ];
    }
}