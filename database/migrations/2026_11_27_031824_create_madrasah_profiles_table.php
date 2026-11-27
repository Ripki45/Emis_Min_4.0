<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('madrasah_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('nama_madrasah');
            $table->string('tahun_pelajaran')->default('2026/2027 - Ganjil');
            $table->string('nsm', 20)->nullable();
            $table->string('npsn', 20)->nullable();
            $table->string('kemenag_kab')->nullable();
            $table->text('alamat')->nullable();
            $table->string('tempat_surat', 100)->default('Ciamis');
            $table->string('website')->nullable();
            $table->string('email')->nullable();
            $table->string('kepala_nama')->nullable();
            $table->string('kepala_nip', 30)->nullable();
            $table->string('operator_nama')->nullable();
            $table->string('operator_hp', 30)->nullable();
            $table->string('logo_kiri')->nullable();
            $table->string('logo_kanan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('madrasah_profiles');
    }
};