<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gurus', function (Blueprint $table) {
            $table->id();

            // Tab 1: Identitas Pribadi
            $table->string('gelar_depan', 30)->nullable();
            $table->string('nama')->index();
            $table->string('gelar_belakang', 50)->nullable();
            $table->string('nik', 16)->unique();
            $table->string('no_kk', 16)->nullable();
            $table->string('jk', 1)->default('L');
            $table->string('agama', 30)->default('Islam');
            $table->string('tempat_lahir', 100)->nullable();
            $table->date('tgl_lahir')->nullable();
            $table->string('nama_ibu')->nullable();
            $table->string('status_nikah', 30)->default('Kawin');
            $table->string('hp', 30)->nullable();
            $table->string('email')->nullable();
            $table->text('alamat')->nullable();

            // Tab 2: Registrasi & Kepegawaian EMIS
            $table->string('pegid', 30)->nullable()->index();
            $table->string('npk', 30)->nullable()->index();
            $table->string('nuptk', 20)->nullable()->index();
            $table->string('nip', 25)->nullable()->index();
            $table->string('status_pegawai', 50)->default('GTT / Honorer')->index();
            $table->string('jenis_ptk', 60)->default('Guru Kelas MI');
            $table->string('golongan', 30)->nullable();
            $table->date('tmt_awal')->nullable();
            $table->date('tmt_madrasah')->nullable();
            $table->string('inpassing', 20)->default('Belum');
            $table->string('status_aktif', 30)->default('Aktif')->index();
            $table->string('no_sk')->nullable();

            // Tab 3: Pendidikan & Sertifikasi
            $table->string('pendidikan', 30)->default('D4/S1');
            $table->string('prodi')->nullable();
            $table->string('kampus')->nullable();
            $table->string('tahun_lulus', 4)->nullable();
            $table->string('status_sertifikasi', 30)->default('Belum Sertifikasi')->index();
            $table->string('nrg', 30)->nullable();
            $table->string('no_serdik', 50)->nullable();
            $table->string('mapel_sertifikasi')->nullable();
            $table->string('tahun_sertifikasi', 4)->nullable();

            // Tab 4: Penugasan & JTM
            $table->string('satminkal', 40)->default('Satminkal (Induk)');
            $table->string('mapel_utama')->nullable();
            $table->unsignedSmallInteger('jtm')->default(24);
            $table->string('tugas_tambahan')->default('Tidak Ada');
            $table->string('rekening')->nullable();
            $table->string('npwp', 40)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gurus');
    }
};