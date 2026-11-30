<?php

namespace App\Http\Controllers\Pmb;

use App\Http\Controllers\Controller;
use App\Models\MadrasahProfile;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class ParentAuthController extends Controller
{
    public function showLogin(): Response
    {
        return Inertia::render('pmb/Parent/Login', [
            'profile' => MadrasahProfile::current(),
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'no_pendaftaran' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string', 'max:100'],
        ], [
            'no_pendaftaran.required' => 'Masukkan Nomor Pendaftaran (contoh: PMB26-0001).',
            'password.required' => 'Masukkan Password (default: NISN atau Tgl Lahir DDMMYYYY).',
        ]);

        $loginKey = strtoupper(trim($credentials['no_pendaftaran']));

        $user = User::query()
            ->where('role', User::ROLE_ORANG_TUA)
            ->where(function ($q) use ($loginKey) {
                $q->whereRaw('UPPER(username) = ?', [$loginKey])
                    ->orWhereRaw('UPPER(email) = ?', [$loginKey]);
            })
            ->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return back()
                ->withInput($request->only('no_pendaftaran'))
                ->withErrors([
                    'no_pendaftaran' => 'Nomor Pendaftaran atau Password tidak cocok.',
                ]);
        }

        if (! $user->is_active) {
            return back()->withErrors([
                'no_pendaftaran' => 'Akun Orang Tua ini sedang dinonaktifkan oleh panitia.',
            ]);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->route('pmb.parent.dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('pmb.public.index');
    }
}