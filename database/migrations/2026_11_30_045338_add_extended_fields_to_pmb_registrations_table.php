<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pmb_registrations', function (Blueprint $table) {
            // Step 1: Tambahan scan PKH & KKS
            if (! Schema::hasColumn('pmb_registrations', 'file_pkh')) {
                $table->string('file_pkh')->nullable()->after('file_kip');
            }
            if (! Schema::hasColumn('pmb_registrations', 'file_kks')) {
                $table->string('file_kks')->nullable()->after('file_pkh');
            }

            // Step 2: Identitas tambahan (NIS lokal, Asal Negara WNA, Dusun)
            if (! Schema::hasColumn('pmb_registrations', 'nis_lokal')) {
                $table->string('nis_lokal', 30)->nullable()->after('nisn');
            }
            if (! Schema::hasColumn('pmb_registrations', 'asal_negara')) {
                $table->string('asal_negara', 80)->nullable()->after('kewarganegaraan');
            }
            if (! Schema::hasColumn('pmb_registrations', 'dusun')) {
                $table->string('dusun', 100)->nullable()->after('desa');
            }

            // Step 4: Domisili / Pesantren / Kos / Panti Asuhan terpisah dari alamat identitas
            if (! Schema::hasColumn('pmb_registrations', 'nama_tempat_tinggal')) {
                $table->string('nama_tempat_tinggal')->nullable()->after('tempat_tinggal');
            }
            if (! Schema::hasColumn('pmb_registrations', 'nsp_pesantren')) {
                $table->string('nsp_pesantren', 30)->nullable()->after('nama_tempat_tinggal');
            }
            if (! Schema::hasColumn('pmb_registrations', 'tinggal_provinsi')) {
                $table->string('tinggal_provinsi', 100)->nullable()->after('nsp_pesantren');
            }
            if (! Schema::hasColumn('pmb_registrations', 'tinggal_kabupaten')) {
                $table->string('tinggal_kabupaten', 100)->nullable()->after('tinggal_provinsi');
            }
            if (! Schema::hasColumn('pmb_registrations', 'tinggal_kecamatan')) {
                $table->string('tinggal_kecamatan', 100)->nullable()->after('tinggal_kabupaten');
            }
            if (! Schema::hasColumn('pmb_registrations', 'tinggal_desa')) {
                $table->string('tinggal_desa', 100)->nullable()->after('tinggal_kecamatan');
            }
            if (! Schema::hasColumn('pmb_registrations', 'tinggal_dusun')) {
                $table->string('tinggal_dusun', 100)->nullable()->after('tinggal_desa');
            }
            if (! Schema::hasColumn('pmb_registrations', 'tinggal_alamat')) {
                $table->string('tinggal_alamat')->nullable()->after('tinggal_dusun');
            }
            if (! Schema::hasColumn('pmb_registrations', 'tinggal_rt')) {
                $table->string('tinggal_rt', 10)->nullable()->after('tinggal_alamat');
            }
            if (! Schema::hasColumn('pmb_registrations', 'tinggal_rw')) {
                $table->string('tinggal_rw', 10)->nullable()->after('tinggal_rt');
            }

            // Step 5: Detail Ayah, Ibu & Wali
            if (! Schema::hasColumn('pmb_registrations', 'ayah_hubungan')) {
                $table->string('ayah_hubungan', 30)->default('Ayah Kandung')->after('ayah_nama');
            }
            if (! Schema::hasColumn('pmb_registrations', 'ayah_tempat_lahir')) {
                $table->string('ayah_tempat_lahir', 100)->nullable()->after('ayah_nik');
            }
            if (! Schema::hasColumn('pmb_registrations', 'ayah_tgl_lahir')) {
                $table->date('ayah_tgl_lahir')->nullable()->after('ayah_tempat_lahir');
            }
            if (! Schema::hasColumn('pmb_registrations', 'ayah_hp')) {
                $table->string('ayah_hp', 30)->nullable()->after('ayah_penghasilan');
            }

            if (! Schema::hasColumn('pmb_registrations', 'ibu_hubungan')) {
                $table->string('ibu_hubungan', 30)->default('Ibu Kandung')->after('ibu_nama');
            }
            if (! Schema::hasColumn('pmb_registrations', 'ibu_tempat_lahir')) {
                $table->string('ibu_tempat_lahir', 100)->nullable()->after('ibu_nik');
            }
            if (! Schema::hasColumn('pmb_registrations', 'ibu_tgl_lahir')) {
                $table->date('ibu_tgl_lahir')->nullable()->after('ibu_tempat_lahir');
            }
            if (! Schema::hasColumn('pmb_registrations', 'ibu_hp')) {
                $table->string('ibu_hp', 30)->nullable()->after('ibu_penghasilan');
            }

            if (! Schema::hasColumn('pmb_registrations', 'wali_tempat_lahir')) {
                $table->string('wali_tempat_lahir', 100)->nullable()->after('wali_nik');
            }
            if (! Schema::hasColumn('pmb_registrations', 'wali_tgl_lahir')) {
                $table->date('wali_tgl_lahir')->nullable()->after('wali_tempat_lahir');
            }
            if (! Schema::hasColumn('pmb_registrations', 'wali_pendidikan')) {
                $table->string('wali_pendidikan', 60)->nullable()->after('wali_tgl_lahir');
            }

            // Step 6: Bank & Rekening PIP / PKH / KKS serta Detail Disabilitas
            if (! Schema::hasColumn('pmb_registrations', 'bank_pip')) {
                $table->string('bank_pip', 80)->nullable()->after('no_kip');
            }
            if (! Schema::hasColumn('pmb_registrations', 'rek_pip')) {
                $table->string('rek_pip', 80)->nullable()->after('bank_pip');
            }
            if (! Schema::hasColumn('pmb_registrations', 'nama_rek_pip')) {
                $table->string('nama_rek_pip')->nullable()->after('rek_pip');
            }

            if (! Schema::hasColumn('pmb_registrations', 'bank_pkh')) {
                $table->string('bank_pkh', 80)->nullable()->after('no_pkh');
            }
            if (! Schema::hasColumn('pmb_registrations', 'rek_pkh')) {
                $table->string('rek_pkh', 80)->nullable()->after('bank_pkh');
            }
            if (! Schema::hasColumn('pmb_registrations', 'nama_rek_pkh')) {
                $table->string('nama_rek_pkh')->nullable()->after('rek_pkh');
            }

            if (! Schema::hasColumn('pmb_registrations', 'bank_kks')) {
                $table->string('bank_kks', 80)->nullable()->after('no_kks');
            }
            if (! Schema::hasColumn('pmb_registrations', 'rek_kks')) {
                $table->string('rek_kks', 80)->nullable()->after('bank_kks');
            }
            if (! Schema::hasColumn('pmb_registrations', 'nama_rek_kks')) {
                $table->string('nama_rek_kks')->nullable()->after('rek_kks');
            }

            if (! Schema::hasColumn('pmb_registrations', 'status_disabilitas')) {
                $table->string('status_disabilitas', 10)->default('Tidak')->after('gol_darah');
            }
            if (! Schema::hasColumn('pmb_registrations', 'disabilitas_keterangan')) {
                $table->string('disabilitas_keterangan')->nullable()->after('disabilitas');
            }
        });
    }

    public function down(): void
    {
        $columns = [
            'file_pkh', 'file_kks', 'nis_lokal', 'asal_negara', 'dusun',
            'nama_tempat_tinggal', 'nsp_pesantren', 'tinggal_provinsi',
            'tinggal_kabupaten', 'tinggal_kecamatan', 'tinggal_desa',
            'tinggal_dusun', 'tinggal_alamat', 'tinggal_rt', 'tinggal_rw',
            'ayah_hubungan', 'ayah_tempat_lahir', 'ayah_tgl_lahir', 'ayah_hp',
            'ibu_hubungan', 'ibu_tempat_lahir', 'ibu_tgl_lahir', 'ibu_hp',
            'wali_tempat_lahir', 'wali_tgl_lahir', 'wali_pendidikan',
            'bank_pip', 'rek_pip', 'nama_rek_pip',
            'bank_pkh', 'rek_pkh', 'nama_rek_pkh',
            'bank_kks', 'rek_kks', 'nama_rek_kks',
            'status_disabilitas', 'disabilitas_keterangan',
        ];

        Schema::table('pmb_registrations', function (Blueprint $table) use ($columns) {
            foreach ($columns as $col) {
                if (Schema::hasColumn('pmb_registrations', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};