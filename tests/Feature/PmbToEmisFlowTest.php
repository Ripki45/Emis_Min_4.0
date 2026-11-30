<?php

use App\Models\MasterSchool;
use App\Models\PmbRegistration;
use App\Models\PmbRegistrationType;
use App\Models\Rombel;
use App\Models\Student;
use App\Models\User;
use App\Services\PmbToEmisSyncService;
use Illuminate\Support\Facades\Hash;

test('complete pmb to emis flow prevents duplicates and links single source of truth', function () {
    $superadmin = User::factory()->create([
        'role' => User::ROLE_SUPERADMIN,
        'is_active' => true,
    ]);

    $school = MasterSchool::create([
        'nama_sekolah' => 'RA NURUL HUDA',
        'jenjang' => 'RA',
        'npsn' => '69900001',
        'is_active' => true,
    ]);

    $type = PmbRegistrationType::create([
        'kode' => 'BARU',
        'nama' => 'Murid Baru',
        'emis_mapping' => 'Siswa Baru',
        'is_active' => true,
    ]);

    $rombelA = Rombel::create(['tingkat' => '1', 'kode' => '1A', 'wali_nama' => 'Ustadzah A']);
    $rombelB = Rombel::create(['tingkat' => '1', 'kode' => '1B', 'wali_nama' => 'Ustadzah B']);

    // 1. Pendaftaran publik tanpa login
    $this->post(route('pmb.public.register.store'), [
        'pmb_registration_type_id' => $type->id,
        'master_school_id' => $school->id,
        'nama' => 'Budi Santoso',
        'nik' => '3207010101200010',
        'jk' => 'L',
        'tempat_lahir' => 'Ciamis',
        'tgl_lahir' => '2020-02-15',
        'tingkat_tujuan' => '1',
        'ibu_nama' => 'Siti Aminah',
        'ortu_hp' => '081234567890',
    ])->assertRedirect(route('pmb.parent.dashboard'));

    $reg = PmbRegistration::where('nik', '3207010101200010')->firstOrFail();
    $parentUser = User::findOrFail($reg->parent_user_id);

    // 2. Role isolation: Orang Tua tidak boleh mengakses EMIS atau PMB Admin
    $this->actingAs($parentUser)->get(route('emis.dashboard'))->assertForbidden();
    $this->actingAs($parentUser)->get(route('pmb.admin.calon-siswa.index'))->assertForbidden();
    $this->actingAs($parentUser)->get(route('dashboard'))->assertRedirect(route('pmb.parent.dashboard'));

    // 3. Mencegah NIK ganda di pendaftaran publik kedua
    auth()->logout();
    $this->post(route('pmb.public.register.store'), [
        'pmb_registration_type_id' => $type->id,
        'nama' => 'Budi Duplikat',
        'nik' => '3207010101200010',
        'jk' => 'L',
        'tempat_lahir' => 'Ciamis',
        'tgl_lahir' => '2020-02-15',
        'tingkat_tujuan' => '1',
        'ibu_nama' => 'Siti Aminah',
        'ortu_hp' => '081234567890',
    ])->assertSessionHasErrors('nik');
    expect(PmbRegistration::where('nik', '3207010101200010')->count())->toBe(1);

    // 4. Plotting kelas ditolak jika siswa belum Daftar Ulang
    $this->actingAs($superadmin)
        ->post(route('pmb.admin.sorting-kelas.assign'), [
            'ids' => [$reg->id],
            'target_rombel_id' => $rombelA->id,
        ])
        ->assertSessionHasErrors('plot');

    $this->actingAs($superadmin)
        ->post(route('pmb.admin.sorting-kelas.auto-plot'), [
            'ids' => [$reg->id],
            'rombel_ids' => [$rombelA->id, $rombelB->id],
        ])
        ->assertSessionHasErrors('plot');

    // 4b. Verifikasi Daftar Ulang ditolak bila checklist persyaratan belum lengkap (kurang dari 5/5)
    $this->actingAs($superadmin)
        ->post(route('pmb.admin.calon-siswa.verifikasi', $reg), [
            'status_pendaftaran' => 'Daftar Ulang',
            'cek_berkas_fisik' => ['kk' => true, 'akta' => true],
        ])
        ->assertSessionHasErrors('cek_berkas_fisik');
    expect($reg->fresh()->sudah_daftar_ulang)->toBeFalse();

    // 4c. Verifikasi Daftar Ulang berhasil setelah seluruh 5 persyaratan diceklis + Auto-Plot + Sinkron EMIS
    $this->actingAs($superadmin)
        ->post(route('pmb.admin.calon-siswa.verifikasi', $reg), [
            'status_pendaftaran' => 'Daftar Ulang',
            'cek_berkas_fisik' => [
                'kk' => true,
                'akta' => true,
                'ijazah_ra' => true,
                'foto' => true,
                'bantuan' => true,
            ],
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($superadmin)
        ->post(route('pmb.admin.sorting-kelas.auto-plot'), [
            'ids' => [$reg->id],
            'rombel_ids' => [$rombelA->id, $rombelB->id],
        ])
        ->assertSessionHasNoErrors();

    $reg->refresh();
    expect($reg->target_rombel_id)->not->toBeNull();

    $this->actingAs($superadmin)
        ->post(route('pmb.admin.sorting-kelas.sync-emis'), [
            'ids' => [$reg->id],
        ])
        ->assertSessionHasNoErrors();

    $reg->refresh();
    expect($reg->status_pendaftaran)->toBe('Sudah Masuk EMIS');
    expect($reg->student_id)->not->toBeNull();
    expect(Student::where('nik', '3207010101200010')->count())->toBe(1);

    $student = Student::findOrFail($reg->student_id);
    expect($student->rombel_id)->toBe($reg->target_rombel_id);
    expect(strlen($student->nisn))->toBe(10);

    // 5. Sinkronisasi ulang (idempotensi) tidak boleh membuat data ganda
    $syncResult = app(PmbToEmisSyncService::class)->syncMany([$reg->id]);
    expect($syncResult['synced'])->toBe(0);
    expect($syncResult['skipped'])->toBe(1);
    expect(Student::where('nik', '3207010101200010')->count())->toBe(1);

    // 6. Data yang sudah masuk EMIS dilindungi dari hapus / edit ulang staging
    $this->actingAs($superadmin)
        ->delete(route('pmb.admin.calon-siswa.destroy', $reg))
        ->assertSessionHasErrors('delete');
    expect(PmbRegistration::find($reg->id))->not->toBeNull();
});

test('admin sekolah cannot access emis superadmin routes', function () {
    $school = MasterSchool::create(['nama_sekolah' => 'TK Melati', 'jenjang' => 'TK', 'is_active' => true]);
    $schoolAdmin = User::create([
        'name' => 'Admin TK',
        'email' => 'tk@example.com',
        'password' => Hash::make('secret123'),
        'role' => User::ROLE_ADMIN_SEKOLAH,
        'master_school_id' => $school->id,
        'is_active' => true,
    ]);

    $this->actingAs($schoolAdmin)->get(route('emis.dashboard'))->assertForbidden();
    $this->actingAs($schoolAdmin)->get(route('emis.siswa.index'))->assertForbidden();
    $this->actingAs($schoolAdmin)->get(route('dashboard'))->assertRedirect(route('pmb.school.dashboard'));
});

test('emis student form stores and syncs extended pmb fields while preserving emis fields', function () {
    $superadmin = User::factory()->create([
        'role' => User::ROLE_SUPERADMIN,
        'is_active' => true,
    ]);

    $school = MasterSchool::create([
        'nama_sekolah' => 'RA AL-HUDA MAPARAH',
        'jenjang' => 'RA',
        'npsn' => '69700011',
        'is_active' => true,
    ]);

    $rombel = Rombel::create(['tingkat' => '1', 'kode' => '1-A', 'wali_nama' => 'Guru A']);

    $this->actingAs($superadmin)
        ->get(route('emis.siswa.create'))
        ->assertOk();

    $this->actingAs($superadmin)
        ->post(route('emis.siswa.store'), [
            'nama' => 'Siti Fatimah',
            'jk' => 'P',
            'nisn' => '0123456789',
            'nik' => '3207015505200001',
            'no_kk' => '3207010101100001',
            'tingkat' => '1',
            'rombel' => '1-A',
            'rombel_masuk' => '1-A',
            'tgl_masuk' => '2026-07-14',
            'jenis_pendaftaran' => 'Siswa Baru',
            'status_siswa' => 'Aktif',
            'master_school_id' => $school->id,
            'no_ijazah_asal' => 'SKL-RA/001/2026',
            'no_un_sebelumnya' => '3207-LU-2020-001',
            'provinsi' => 'JAWA BARAT',
            'kabupaten' => 'KABUPATEN CIAMIS',
            'kecamatan' => 'PANJALU',
            'desa' => 'MAPARAH',
            'dusun' => 'Maparah Kaler',
            'alamat_jalan' => 'Jl. Raya Panjalu No. 10',
            'kode_pos' => '46264',
            'tempat_tinggal' => 'Pondok Pesantren',
            'nama_pondok' => 'PP Miftahul Huda',
            'nsp_pesantren' => '510032070001',
            'tinggal_provinsi' => 'JAWA BARAT',
            'tinggal_kabupaten' => 'KABUPATEN CIAMIS',
            'tinggal_kecamatan' => 'PANJALU',
            'tinggal_desa' => 'MAPARAH',
            'jarak' => '1 - 3 km',
            'transportasi' => 'Jalan Kaki',
            'waktu_tempuh' => '10 - 19 Menit',
            'ayah_hubungan' => 'Ayah Kandung',
            'ayah_nama' => 'Ahmad',
            'ayah_status' => 'Masih Hidup',
            'ayah_tempat_lahir' => 'Ciamis',
            'ayah_tgl_lahir' => '1988-03-10',
            'ayah_hp' => '081211112222',
            'ibu_hubungan' => 'Ibu Kandung',
            'ibu_nama' => 'Aminah',
            'ibu_status' => 'Masih Hidup',
            'status_pip' => 'Ya',
            'no_kip' => 'KIP-001',
            'bank_pip' => 'BRI (Bank Rakyat Indonesia)',
            'rek_pip' => '1234567890',
            'nama_rek_pip' => 'SITI FATIMAH',
            'status_pkh' => 'Tidak',
            'status_kks' => 'Tidak',
            'status_disabilitas' => 'Ya',
            'disabilitas' => 'Slow Learner',
            'disabilitas_keterangan' => 'Pendampingan membaca',
        ])
        ->assertRedirect(route('emis.siswa.index'));

    $student = Student::where('nik', '3207015505200001')->firstOrFail();
    expect($student->master_school_id)->toBe($school->id);
    expect($student->asal_sekolah)->toBe('RA AL-HUDA MAPARAH');
    expect($student->npsn_asal)->toBe('69700011');
    expect($student->no_un_sebelumnya)->toBe('3207-LU-2020-001');
    expect($student->dusun)->toBe('Maparah Kaler');
    expect($student->tinggal_desa)->toBe('MAPARAH');
    expect($student->ayah_ttl)->toBe('Ciamis, 1988-03-10');
    expect($student->ortu_hp)->toBe('081211112222');
    expect($student->bank_pip)->toBe('BRI (Bank Rakyat Indonesia)');
    expect($student->status_disabilitas)->toBe('Ya');
    expect($student->disabilitas)->toBe('Slow Learner');
    expect($student->rombel_id)->toBe($rombel->id);
});

test('bell notifications record real pmb and admin events and can be marked read', function () {
    $superadmin = User::factory()->create([
        'role' => User::ROLE_SUPERADMIN,
        'is_active' => true,
    ]);

    $school = MasterSchool::create([
        'nama_sekolah' => 'RA MUTIARA',
        'jenjang' => 'RA',
        'npsn' => '69800002',
        'is_active' => true,
    ]);

    $schoolAdmin = User::create([
        'name' => 'Admin RA Mutiara',
        'email' => 'ramutiara@example.com',
        'password' => Hash::make('secret123'),
        'role' => User::ROLE_ADMIN_SEKOLAH,
        'master_school_id' => $school->id,
        'is_active' => true,
    ]);

    $type = PmbRegistrationType::create([
        'kode' => 'BARU',
        'nama' => 'Murid Baru',
        'emis_mapping' => 'Siswa Baru',
        'is_active' => true,
    ]);

    // Pendaftaran dari Admin Sekolah memicu notifikasi ke Superadmin
    $this->actingAs($schoolAdmin)
        ->post(route('pmb.school.store'), [
            'pmb_registration_type_id' => $type->id,
            'tingkat_tujuan' => '1',
            'nama' => 'Zaki Pratama',
            'nik' => '3207010101200099',
            'jk' => 'L',
            'tempat_lahir' => 'Ciamis',
            'tgl_lahir' => '2020-04-01',
            'ibu_nama' => 'Rina Marlina',
            'ortu_hp' => '081299998888',
        ])
        ->assertSessionHasNoErrors();

    expect($superadmin->fresh()->unreadNotifications()->count())->toBe(1);
    $firstNotif = $superadmin->fresh()->notifications()->firstOrFail();
    expect($firstNotif->data['title'])->toContain('RA MUTIARA');

    // Tandai satu notifikasi dibaca
    $this->actingAs($superadmin)
        ->post(route('notifications.read', $firstNotif->id))
        ->assertRedirect();
    expect($superadmin->fresh()->unreadNotifications()->count())->toBe(0);

    // Tambah notifikasi dari pendaftaran publik lalu test mark-all-read
    auth()->logout();
    $this->post(route('pmb.public.register.store'), [
        'pmb_registration_type_id' => $type->id,
        'nama' => 'Alya Putri',
        'nik' => '3207015505200088',
        'jk' => 'P',
        'tempat_lahir' => 'Ciamis',
        'tgl_lahir' => '2020-06-15',
        'tingkat_tujuan' => '1',
        'ibu_nama' => 'Sari Dewi',
        'ortu_hp' => '081277776666',
    ])->assertRedirect(route('pmb.parent.dashboard'));

    expect($superadmin->fresh()->unreadNotifications()->count())->toBe(1);

    $this->actingAs($superadmin)
        ->post(route('notifications.read-all'))
        ->assertRedirect();
    expect($superadmin->fresh()->unreadNotifications()->count())->toBe(0);
});
