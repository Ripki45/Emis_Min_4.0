<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            // Berkas scan persyaratan (sinkron dengan PMB)
            if (! Schema::hasColumn('students', 'file_kk')) {
                $table->string('file_kk')->nullable()->after('foto');
            }
            if (! Schema::hasColumn('students', 'file_ijazah_ra')) {
                $table->string('file_ijazah_ra')->nullable()->after('file_kk');
            }
            if (! Schema::hasColumn('students', 'file_akta')) {
                $table->string('file_akta')->nullable()->after('file_ijazah_ra');
            }
            if (! Schema::hasColumn('students', 'file_kip')) {
                $table->string('file_kip')->nullable()->after('file_akta');
            }
            if (! Schema::hasColumn('students', 'file_pkh')) {
                $table->string('file_pkh')->nullable()->after('file_kip');
            }
            if (! Schema::hasColumn('students', 'file_kks')) {
                $table->string('file_kks')->nullable()->after('file_pkh');
            }

            // Identitas & asal sekolah tambahan
            if (! Schema::hasColumn('students', 'asal_negara')) {
                $table->string('asal_negara', 80)->nullable()->after('kewarganegaraan');
            }
            if (! Schema::hasColumn('students', 'master_school_id')) {
                $table->foreignId('master_school_id')
                    ->nullable()
                    ->after('jenis_pendaftaran')
                    ->constrained('master_schools')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('students', 'dusun')) {
                $table->string('dusun', 100)->nullable()->after('desa');
            }

            // Alamat domisili / tempat tinggal terpisah dari alamat identitas
            if (! Schema::hasColumn('students', 'tinggal_provinsi')) {
                $table->string('tinggal_provinsi', 100)->nullable()->after('nama_pondok');
            }
            if (! Schema::hasColumn('students', 'tinggal_kabupaten')) {
                $table->string('tinggal_kabupaten', 100)->nullable()->after('tinggal_provinsi');
            }
            if (! Schema::hasColumn('students', 'tinggal_kecamatan')) {
                $table->string('tinggal_kecamatan', 100)->nullable()->after('tinggal_kabupaten');
            }
            if (! Schema::hasColumn('students', 'tinggal_desa')) {
                $table->string('tinggal_desa', 100)->nullable()->after('tinggal_kecamatan');
            }
            if (! Schema::hasColumn('students', 'tinggal_dusun')) {
                $table->string('tinggal_dusun', 100)->nullable()->after('tinggal_desa');
            }
            if (! Schema::hasColumn('students', 'tinggal_alamat')) {
                $table->string('tinggal_alamat')->nullable()->after('tinggal_dusun');
            }
            if (! Schema::hasColumn('students', 'tinggal_rt')) {
                $table->string('tinggal_rt', 10)->nullable()->after('tinggal_alamat');
            }
            if (! Schema::hasColumn('students', 'tinggal_rw')) {
                $table->string('tinggal_rw', 10)->nullable()->after('tinggal_rt');
            }

            // Detail Ayah, Ibu & Wali terstruktur
            if (! Schema::hasColumn('students', 'ayah_hubungan')) {
                $table->string('ayah_hubungan', 30)->nullable()->after('ayah_nama');
            }
            if (! Schema::hasColumn('students', 'ayah_tempat_lahir')) {
                $table->string('ayah_tempat_lahir', 100)->nullable()->after('ayah_nik');
            }
            if (! Schema::hasColumn('students', 'ayah_tgl_lahir')) {
                $table->date('ayah_tgl_lahir')->nullable()->after('ayah_tempat_lahir');
            }
            if (! Schema::hasColumn('students', 'ayah_hp')) {
                $table->string('ayah_hp', 30)->nullable()->after('ayah_penghasilan');
            }

            if (! Schema::hasColumn('students', 'ibu_hubungan')) {
                $table->string('ibu_hubungan', 30)->nullable()->after('ibu_nama');
            }
            if (! Schema::hasColumn('students', 'ibu_tempat_lahir')) {
                $table->string('ibu_tempat_lahir', 100)->nullable()->after('ibu_nik');
            }
            if (! Schema::hasColumn('students', 'ibu_tgl_lahir')) {
                $table->date('ibu_tgl_lahir')->nullable()->after('ibu_tempat_lahir');
            }
            if (! Schema::hasColumn('students', 'ibu_hp')) {
                $table->string('ibu_hp', 30)->nullable()->after('ibu_penghasilan');
            }

            if (! Schema::hasColumn('students', 'wali_tempat_lahir')) {
                $table->string('wali_tempat_lahir', 100)->nullable()->after('wali_nik');
            }
            if (! Schema::hasColumn('students', 'wali_tgl_lahir')) {
                $table->date('wali_tgl_lahir')->nullable()->after('wali_tempat_lahir');
            }
            if (! Schema::hasColumn('students', 'wali_pendidikan')) {
                $table->string('wali_pendidikan', 60)->nullable()->after('wali_tgl_lahir');
            }

            // Bank & Rekening PIP / PKH / KKS serta Detail Disabilitas
            if (! Schema::hasColumn('students', 'bank_pip')) {
                $table->string('bank_pip', 80)->nullable()->after('no_kip');
            }
            if (! Schema::hasColumn('students', 'bank_pkh')) {
                $table->string('bank_pkh', 80)->nullable()->after('no_pkh');
            }
            if (! Schema::hasColumn('students', 'rek_pkh')) {
                $table->string('rek_pkh', 80)->nullable()->after('bank_pkh');
            }
            if (! Schema::hasColumn('students', 'nama_rek_pkh')) {
                $table->string('nama_rek_pkh')->nullable()->after('rek_pkh');
            }
            if (! Schema::hasColumn('students', 'bank_kks')) {
                $table->string('bank_kks', 80)->nullable()->after('no_kks');
            }
            if (! Schema::hasColumn('students', 'rek_kks')) {
                $table->string('rek_kks', 80)->nullable()->after('bank_kks');
            }
            if (! Schema::hasColumn('students', 'nama_rek_kks')) {
                $table->string('nama_rek_kks')->nullable()->after('rek_kks');
            }
            if (! Schema::hasColumn('students', 'status_disabilitas')) {
                $table->string('status_disabilitas', 10)->default('Tidak')->after('gol_darah');
            }
            if (! Schema::hasColumn('students', 'disabilitas_keterangan')) {
                $table->string('disabilitas_keterangan')->nullable()->after('disabilitas');
            }
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            if (Schema::hasColumn('students', 'master_school_id')) {
                $table->dropConstrainedForeignId('master_school_id');
            }

            $columns = [
                'file_kk', 'file_ijazah_ra', 'file_akta', 'file_kip', 'file_pkh', 'file_kks',
                'asal_negara', 'dusun',
                'tinggal_provinsi', 'tinggal_kabupaten', 'tinggal_kecamatan', 'tinggal_desa',
                'tinggal_dusun', 'tinggal_alamat', 'tinggal_rt', 'tinggal_rw',
                'ayah_hubungan', 'ayah_tempat_lahir', 'ayah_tgl_lahir', 'ayah_hp',
                'ibu_hubungan', 'ibu_tempat_lahir', 'ibu_tgl_lahir', 'ibu_hp',
                'wali_tempat_lahir', 'wali_tgl_lahir', 'wali_pendidikan',
                'bank_pip', 'bank_pkh', 'rek_pkh', 'nama_rek_pkh',
                'bank_kks', 'rek_kks', 'nama_rek_kks',
                'status_disabilitas', 'disabilitas_keterangan',
            ];

            foreach ($columns as $col) {
                if (Schema::hasColumn('students', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
