<?php

use App\Models\Student;
use Inertia\Testing\AssertableInertia as Assert;

test('public welcome page renders pmb landing with cek nisn props without login', function () {
    $response = $this->get(route('home'));

    $response
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('pmb/Public/Landing')
            ->has('profile')
            ->has('setting')
            ->has('banners')
            ->has('stats')
            ->where('searchedNisn', '')
            ->where('student', null)
            ->where('errorMessage', null),
        );
});

test('public welcome page can search student by 10 digit nisn without login', function () {
    $student = Student::create([
        'nisn' => '0191234567',
        'nik' => '3207010101150001',
        'nama' => 'Ahmad Zaki',
        'jk' => 'L',
        'tingkat' => '1',
        'rombel' => '1A',
        'status_siswa' => 'Aktif',
        'jenis_pendaftaran' => 'Siswa Baru',
        'status_pip' => 'Tidak',
        'status_pkh' => 'Tidak',
        'status_kks' => 'Tidak',
        'keluar_dari_madrasah' => 'Aktif',
    ]);

    $response = $this->get(route('home', ['nisn' => $student->nisn]));

    $response
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('pmb/Public/Landing')
            ->where('searchedNisn', '0191234567')
            ->where('errorMessage', null)
            ->where('student.nama', 'Ahmad Zaki')
            ->where('student.nisn', '0191234567'),
        );
});

test('public welcome page validates invalid nisn length', function () {
    $response = $this->get(route('home', ['nisn' => '12345']));

    $response
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('pmb/Public/Landing')
            ->where('student', null)
            ->where('errorMessage', 'NISN harus terdiri dari tepat 10 digit angka.'),
        );
});

test('standalone cek nisn portal page works without login', function () {
    $response = $this->get(route('emis.public.cek-nisn'));

    $response
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('emis/Portal/CekNisn')
            ->has('profile')
            ->where('student', null),
        );
});
