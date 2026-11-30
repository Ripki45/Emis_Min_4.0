<?php

namespace App\Http\Controllers\Pmb;

use App\Http\Controllers\Controller;
use App\Models\MadrasahProfile;
use App\Models\MasterSchool;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class SchoolAuthController extends Controller
{
    public function showLogin(): Response
    {
        return Inertia::render('pmb/School/Login', [
            'profile' => MadrasahProfile::current(),
            'schools' => MasterSchool::query()
                ->where('is_active', true)
                ->orderBy('nama_sekolah')
                ->get(['id', 'nama_sekolah', 'jenjang', 'npsn']),
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'master_school_id' => ['required', 'integer', 'exists:master_schools,id'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:100'],
        ], [
            'master_school_id.required' => 'Pilih Sekolah Asal Anda terlebih dahulu.',
            'email.required' => 'Masukkan alamat email akun Admin Sekolah.',
            'password.required' => 'Masukkan password akun Anda.',
        ]);

        $email = strtolower(trim($credentials['email']));

        $user = User::query()
            ->where('role', User::ROLE_ADMIN_SEKOLAH)
            ->whereRaw('LOWER(email) = ?', [$email])
            ->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return back()
                ->withInput($request->only('email', 'master_school_id'))
                ->withErrors([
                    'email' => 'Email atau password Admin Sekolah tidak cocok.',
                ]);
        }

        if ((int) $user->master_school_id !== (int) $credentials['master_school_id']) {
            return back()
                ->withInput($request->only('email', 'master_school_id'))
                ->withErrors([
                    'master_school_id' => 'Akun email ini tidak terdaftar untuk sekolah yang Anda pilih.',
                ]);
        }

        if (! $user->is_active) {
            return back()
                ->withInput($request->only('email', 'master_school_id'))
                ->withErrors([
                    'email' => 'Akun Admin Sekolah ini sedang dinonaktifkan oleh Superadmin.',
                ]);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->route('pmb.school.dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('pmb.school.login');
    }
}