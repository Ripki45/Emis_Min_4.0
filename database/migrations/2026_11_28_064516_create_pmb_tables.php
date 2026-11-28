<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Master Sekolah Asal (RA / TK / PAUD / SD / MI)
        Schema::create('master_schools', function (Blueprint $table) {
            $table->id();
            $table->string('nama_sekolah');
            $table->string('npsn', 20)->nullable()->unique();
            $table->string('jenjang', 20)->default('RA'); // RA, TK, PAUD, SD, MI, Lainnya
            $table->string('alamat')->nullable();
            $table->string('desa', 100)->nullable();
            $table->string('kecamatan', 100)->nullable();
            $table->string('kepala_sekolah')->nullable();
            $table->string('no_hp', 30)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 2. Master Jenis Pendaftar (Murid Baru / Pindahan)
        Schema::create('pmb_registration_types', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('nama', 100);
            $table->string('emis_mapping', 30)->default('Siswa Baru'); // Siswa Baru / Pindahan
            $table->string('deskripsi')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 3. Pengaturan Tampilan Depan & Popup Pengumuman PMB
        Schema::create('pmb_settings', function (Blueprint $table) {
            $table->id();
            $table->string('tahun_pelajaran', 50)->default('2026/2027');
            $table->boolean('is_open')->default(true);
            $table->string('judul_hero')->default('Penerimaan Murid Baru Madrasah (PPMBM)');
            $table->text('subjudul_hero')->nullable();
            $table->longText('tata_cara')->nullable();
            $table->longText('persyaratan')->nullable();
            $table->string('kontak_nama')->nullable();
            $table->string('kontak_wa', 30)->nullable();
            $table->string('kontak_email')->nullable();
            $table->text('kontak_alamat')->nullable();
            $table->boolean('popup_aktif')->default(false);
            $table->string('popup_judul')->nullable();
            $table->text('popup_isi')->nullable();
            $table->string('popup_gambar')->nullable();
            $table->timestamps();
        });

        // 4. Banner Slide Carousel Landscape
        Schema::create('pmb_banners', function (Blueprint $table) {
            $table->id();
            $table->string('judul');
            $table->string('subjudul')->nullable();
            $table->string('gambar');
            $table->string('link_url')->nullable();
            $table->unsignedInteger('urutan')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 5. Tambahkan Role, Username (No. Pendaftaran), dan Sekolah Mitra di tabel users
        // Aman untuk database hosting: user lama otomatis jadi 'superadmin' & aktif
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'username')) {
                $table->string('username', 50)->nullable()->unique()->after('email');
            }
            if (! Schema::hasColumn('users', 'role')) {
                $table->string('role', 30)->default('superadmin')->index()->after('password');
            }
            if (! Schema::hasColumn('users', 'master_school_id')) {
                $table->foreignId('master_school_id')
                    ->nullable()
                    ->after('role')
                    ->constrained('master_schools')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('users', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('master_school_id');
            }
        });

        // 6. Staging Table Calon Siswa PMB (sinkron penuh dengan struktur EMIS 4.0)
        Schema::create('pmb_registrations', function (Blueprint $table) {
            $table->id();
            $table->string('no_pendaftaran', 30)->unique();
            $table->string('tahun_pelajaran', 50)->default('2026/2027')->index();
            $table->foreignId('master_school_id')->nullable()->constrained('master_schools')->nullOnDelete();
            $table->foreignId('pmb_registration_type_id')->nullable()->constrained('pmb_registration_types')->nullOnDelete();
            $table->foreignId('parent_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('target_rombel_id')->nullable()->constrained('rombels')->nullOnDelete();
            $table->foreignId('student_id')->nullable()->constrained('students')->nullOnDelete();

            // Status alur PMB -> Daftar Ulang -> EMIS
            $table->string('status_pendaftaran', 30)->default('Mendaftar')->index();
            // Mendaftar, Diverifikasi, Diterima, Daftar Ulang, Cadangan, Ditolak, Sudah Masuk EMIS
            $table->string('default_password_source', 20)->default('tgl_lahir'); // nisn | tgl_lahir
            $table->boolean('sudah_daftar_ulang')->default(false);
            $table->timestamp('tgl_daftar_ulang')->nullable();
            $table->json('cek_berkas_fisik')->nullable(); // {kk: true, akta: true, ijazah_ra: true, foto: true}
            $table->timestamp('synced_to_emis_at')->nullable();
            $table->text('catatan_panitia')->nullable();

            // Identitas Inti Siswa (EMIS)
            $table->string('foto')->nullable();
            $table->string('nisn', 10)->nullable()->index();
            $table->string('nik', 16)->unique();
            $table->string('no_kk', 16)->nullable();
            $table->string('nama');
            $table->string('tempat_lahir', 100)->nullable();
            $table->date('tgl_lahir')->nullable();
            $table->enum('jk', ['L', 'P'])->default('L');
            $table->string('agama', 30)->default('Islam');
            $table->string('kewarganegaraan', 10)->default('WNI');
            $table->unsignedTinyInteger('anak_ke')->default(1);
            $table->unsignedTinyInteger('jml_saudara')->default(0);
            $table->string('hp_siswa', 30)->nullable();
            $table->string('hobi')->nullable();
            $table->string('cita_cita')->nullable();

            // Asal Sekolah & Rencana Tingkat
            $table->string('tingkat_tujuan', 2)->default('1');
            $table->string('asal_sekolah')->nullable();
            $table->string('npsn_asal', 20)->nullable();
            $table->string('no_ijazah_asal', 60)->nullable();
            $table->string('no_akta_lahir', 60)->nullable();

            // Alamat & Transportasi
            $table->string('tempat_tinggal', 50)->default('Bersama Orang Tua');
            $table->string('alamat_jalan')->nullable();
            $table->string('rt', 10)->nullable();
            $table->string('rw', 10)->nullable();
            $table->string('desa', 100)->nullable();
            $table->string('kecamatan', 100)->nullable();
            $table->string('kabupaten', 100)->default('Kab. Ciamis');
            $table->string('provinsi', 100)->default('Jawa Barat');
            $table->string('kode_pos', 10)->nullable();
            $table->string('jarak', 60)->nullable();
            $table->string('transportasi', 60)->nullable();
            $table->string('waktu_tempuh', 60)->nullable();

            // Data Orang Tua & Wali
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

            // Bantuan Sosial & Kesehatan
            $table->string('status_pip', 10)->default('Tidak');
            $table->string('no_kip', 50)->nullable();
            $table->string('status_pkh', 10)->default('Tidak');
            $table->string('no_pkh', 50)->nullable();
            $table->string('status_kks', 10)->default('Tidak');
            $table->string('no_kks', 50)->nullable();
            $table->unsignedSmallInteger('tb')->nullable();
            $table->unsignedSmallInteger('bb')->nullable();
            $table->unsignedSmallInteger('lingkar_kepala')->nullable();
            $table->string('gol_darah', 15)->default('Tidak Tahu');
            $table->string('disabilitas', 60)->default('Tidak Ada');

            // Lampiran Berkas Digital (opsional diunggah ortu / sekolah)
            $table->string('file_kk')->nullable();
            $table->string('file_akta')->nullable();
            $table->string('file_ijazah_ra')->nullable();
            $table->string('file_kip')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pmb_registrations');

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'master_school_id')) {
                $table->dropConstrainedForeignId('master_school_id');
            }
            foreach (['username', 'role', 'is_active'] as $col) {
                if (Schema::hasColumn('users', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::dropIfExists('pmb_banners');
        Schema::dropIfExists('pmb_settings');
        Schema::dropIfExists('pmb_registration_types');
        Schema::dropIfExists('master_schools');
    }
};