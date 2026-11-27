<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();

            // Step 1: Identitas & Foto
            $table->string('foto')->nullable();
            $table->string('nis_lokal', 30)->nullable()->index();
            $table->string('nisn', 10)->unique();
            $table->string('nik', 16)->unique();
            $table->string('no_kk', 16)->nullable();
            $table->string('nama')->index();
            $table->string('tempat_lahir', 100)->nullable();
            $table->date('tgl_lahir')->nullable();
            $table->string('jk', 1)->default('L');
            $table->string('agama', 30)->default('Islam');
            $table->string('kewarganegaraan', 10)->default('WNI');
            $table->unsignedTinyInteger('anak_ke')->default(1);
            $table->unsignedTinyInteger('jml_saudara')->default(0);
            $table->string('hp_siswa', 30)->nullable();
            $table->string('hobi')->nullable();
            $table->string('cita_cita')->nullable();

            // Step 2: Rombel MI & Asal RA/TK
            $table->foreignId('rombel_id')
                ->nullable()
                ->constrained('rombels')
                ->nullOnDelete();
            $table->string('tingkat', 2)->default('1')->index();
            $table->string('rombel', 20)->nullable()->index();
            $table->string('rombel_masuk', 20)->nullable();
            $table->string('status_siswa', 30)->default('Aktif')->index();
            $table->date('tgl_masuk')->nullable();
            $table->string('jenis_pendaftaran', 30)->default('Siswa Baru')->index();
            $table->string('asal_sekolah')->nullable();
            $table->string('npsn_asal', 20)->nullable();
            $table->string('no_ijazah_asal', 60)->nullable();
            $table->string('no_un_sebelumnya', 60)->nullable(); // No. Registrasi Akta Lahir

            // Step 3: Alamat & Pesantren
            $table->string('tempat_tinggal', 50)->default('Bersama Orang Tua');
            $table->string('nsp_pesantren', 30)->nullable();
            $table->string('nama_pondok')->nullable();
            $table->string('alamat_jalan')->nullable();
            $table->string('rt', 10)->nullable();
            $table->string('rw', 10)->nullable();
            $table->string('desa', 100)->nullable();
            $table->string('kecamatan', 100)->nullable();
            $table->string('kabupaten', 100)->nullable();
            $table->string('provinsi', 100)->nullable();
            $table->string('kode_pos', 10)->nullable();
            $table->string('jarak', 60)->nullable();
            $table->string('transportasi', 60)->nullable();
            $table->string('waktu_tempuh', 60)->nullable();

            // Step 4: Orang Tua & Wali
            $table->string('ayah_nama')->nullable();
            $table->string('ayah_status', 30)->default('Masih Hidup');
            $table->string('ayah_nik', 16)->nullable();
            $table->string('ayah_ttl', 100)->nullable();
            $table->string('ayah_pendidikan', 60)->nullable();
            $table->string('ayah_pekerjaan', 80)->nullable();
            $table->string('ayah_penghasilan', 80)->nullable();

            $table->string('ibu_nama')->nullable();
            $table->string('ibu_status', 30)->default('Masih Hidup');
            $table->string('ibu_nik', 16)->nullable();
            $table->string('ibu_ttl', 100)->nullable();
            $table->string('ibu_pendidikan', 60)->nullable();
            $table->string('ibu_pekerjaan', 80)->nullable();
            $table->string('ibu_penghasilan', 80)->nullable();
            $table->string('ortu_hp', 30)->nullable();

            $table->string('wali_nama')->nullable();
            $table->string('wali_nik', 16)->nullable();
            $table->string('wali_pekerjaan', 80)->nullable();
            $table->string('wali_penghasilan', 80)->nullable();
            $table->string('wali_hubungan', 50)->nullable();
            $table->string('wali_hp', 30)->nullable();

            // Step 5: Bantuan Sosial & Kesehatan
            $table->string('status_pip', 10)->default('Tidak')->index();
            $table->string('no_kip', 50)->nullable();
            $table->string('rek_pip', 80)->nullable();
            $table->string('nama_rek_pip')->nullable();
            $table->string('status_pkh', 10)->default('Tidak');
            $table->string('no_pkh', 50)->nullable();
            $table->string('status_kks', 10)->default('Tidak');
            $table->string('no_kks', 50)->nullable();
            $table->unsignedSmallInteger('tb')->nullable();
            $table->unsignedSmallInteger('bb')->nullable();
            $table->unsignedSmallInteger('lingkar_kepala')->nullable();
            $table->string('gol_darah', 15)->default('Tidak Tahu');
            $table->string('disabilitas', 60)->default('Tidak Ada');

            // Step 6: Riwayat Keluar & Ijazah MI
            $table->string('keluar_dari_madrasah', 50)->default('Masih Aktif');
            $table->date('tgl_keluar')->nullable();
            $table->string('no_seri_ijazah_madrasah', 60)->nullable()->index();
            $table->string('sekolah_tujuan')->nullable();
            $table->text('keterangan_keluar')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};