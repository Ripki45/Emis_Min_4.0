<?php

use App\Models\MasterSchool;
use App\Models\PmbRegistration;
use App\Models\PmbRegistrationType;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

test('school login page renders without authentication', function () {
    $this->get(route('pmb.school.login'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('pmb/School/Login'));
});

test('admin sekolah can login with matching school and access dashboard', function () {
    $school = MasterSchool::create([
        'nama_sekolah' => 'RA AL-IKHLAS',
        'jenjang' => 'RA',
        'is_active' => true,
    ]);

    $user = User::create([
        'name' => 'Operator RA Al-Ikhlas',
        'email' => 'ra@example.com',
        'password' => Hash::make('secret123'),
        'role' => User::ROLE_ADMIN_SEKOLAH,
        'master_school_id' => $school->id,
        'is_active' => true,
    ]);

    $this->post(route('pmb.school.login.attempt'), [
        'master_school_id' => $school->id,
        'email' => 'ra@example.com',
        'password' => 'secret123',
    ])->assertRedirect(route('pmb.school.dashboard'));

    $this->actingAs($user)
        ->get(route('pmb.school.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('pmb/School/Dashboard')
            ->where('school.id', $school->id),
        );
});

test('admin sekolah login rejects mismatched school selection', function () {
    $schoolA = MasterSchool::create(['nama_sekolah' => 'RA A', 'jenjang' => 'RA', 'is_active' => true]);
    $schoolB = MasterSchool::create(['nama_sekolah' => 'RA B', 'jenjang' => 'RA', 'is_active' => true]);

    User::create([
        'name' => 'Operator RA A',
        'email' => 'raa@example.com',
        'password' => Hash::make('secret123'),
        'role' => User::ROLE_ADMIN_SEKOLAH,
        'master_school_id' => $schoolA->id,
        'is_active' => true,
    ]);

    $this->post(route('pmb.school.login.attempt'), [
        'master_school_id' => $schoolB->id,
        'email' => 'raa@example.com',
        'password' => 'secret123',
    ])->assertSessionHasErrors('master_school_id');

    $this->assertGuest();
});

test('admin sekolah can register student and edit only own school student', function () {
    $schoolA = MasterSchool::create(['nama_sekolah' => 'RA A', 'jenjang' => 'RA', 'is_active' => true]);
    $schoolB = MasterSchool::create(['nama_sekolah' => 'RA B', 'jenjang' => 'RA', 'is_active' => true]);
    $type = PmbRegistrationType::create([
        'kode' => 'BARU',
        'nama' => 'Murid Baru',
        'emis_mapping' => 'Siswa Baru',
        'is_active' => true,
    ]);

    $adminA = User::create([
        'name' => 'Admin A',
        'email' => 'admina@example.com',
        'password' => Hash::make('secret123'),
        'role' => User::ROLE_ADMIN_SEKOLAH,
        'master_school_id' => $schoolA->id,
        'is_active' => true,
    ]);

    $this->actingAs($adminA)
        ->post(route('pmb.school.store'), [
            'pmb_registration_type_id' => $type->id,
            'tingkat_tujuan' => '1',
            'nama' => 'Siti Aminah',
            'nik' => '3207010101200001',
            'jk' => 'P',
            'tempat_lahir' => 'Ciamis',
            'tgl_lahir' => '2020-01-01',
            'ibu_nama' => 'Fatimah',
            'ortu_hp' => '081234567890',
        ])
        ->assertSessionHasNoErrors();

    $regA = PmbRegistration::where('nik', '3207010101200001')->firstOrFail();
    expect($regA->master_school_id)->toBe($schoolA->id);

    $this->actingAs($adminA)
        ->get(route('pmb.school.edit', $regA))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('pmb/School/Edit'));

    $regB = PmbRegistration::create([
        'no_pendaftaran' => 'PMB-2026-9999',
        'tahun_pelajaran' => '2026/2027',
        'pmb_registration_type_id' => $type->id,
        'master_school_id' => $schoolB->id,
        'nama' => 'Siswa B',
        'nik' => '3207010101200099',
        'jk' => 'L',
        'tingkat_tujuan' => '1',
    ]);

    $this->actingAs($adminA)
        ->get(route('pmb.school.edit', $regB))
        ->assertForbidden();
});

test('non admin sekolah roles are forbidden from school dashboard', function () {
    $superadmin = User::factory()->create([
        'role' => User::ROLE_SUPERADMIN,
        'is_active' => true,
    ]);

    $this->actingAs($superadmin)
        ->get(route('pmb.school.dashboard'))
        ->assertForbidden();
});
