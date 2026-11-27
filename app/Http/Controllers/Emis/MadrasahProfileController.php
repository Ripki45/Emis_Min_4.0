<?php

namespace App\Http\Controllers\Emis;

use App\Http\Controllers\Controller;
use App\Http\Requests\Emis\UpdateMadrasahProfileRequest;
use App\Models\MadrasahProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class MadrasahProfileController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('emis/Profil', [
            'profile' => MadrasahProfile::current(),
        ]);
    }

    public function update(UpdateMadrasahProfileRequest $request): RedirectResponse
    {
        $profile = MadrasahProfile::current();
        $data = $request->safe()->except([
            'logo_kiri',
            'logo_kanan',
            'remove_logo_kiri',
            'remove_logo_kanan',
        ]);

        $data['nama_madrasah'] = strtoupper(trim($data['nama_madrasah']));
        if (! empty($data['kemenag_kab'])) {
            $data['kemenag_kab'] = strtoupper(trim($data['kemenag_kab']));
        }

        // Kelola Logo Kiri (Kemenag)
        if ($request->boolean('remove_logo_kiri') && $profile->logo_kiri) {
            Storage::disk('public')->delete($profile->logo_kiri);
            $data['logo_kiri'] = null;
        }
        if ($request->hasFile('logo_kiri')) {
            if ($profile->logo_kiri) {
                Storage::disk('public')->delete($profile->logo_kiri);
            }
            $data['logo_kiri'] = $request->file('logo_kiri')->store('emis/logos', 'public');
        }

        // Kelola Logo Kanan (Madrasah)
        if ($request->boolean('remove_logo_kanan') && $profile->logo_kanan) {
            Storage::disk('public')->delete($profile->logo_kanan);
            $data['logo_kanan'] = null;
        }
        if ($request->hasFile('logo_kanan')) {
            if ($profile->logo_kanan) {
                Storage::disk('public')->delete($profile->logo_kanan);
            }
            $data['logo_kanan'] = $request->file('logo_kanan')->store('emis/logos', 'public');
        }

        $profile->update($data);

        return back()->with('success', 'Profil madrasah & kop surat berhasil disimpan.');
    }

    public function reset(): RedirectResponse
    {
        $profile = MadrasahProfile::current();

        if ($profile->logo_kiri) {
            Storage::disk('public')->delete($profile->logo_kiri);
        }
        if ($profile->logo_kanan) {
            Storage::disk('public')->delete($profile->logo_kanan);
        }

        $profile->update(MadrasahProfile::defaultAttributes());

        return back()->with('success', 'Profil madrasah dikembalikan ke pengaturan default MIN 1 Ciamis.');
    }
}