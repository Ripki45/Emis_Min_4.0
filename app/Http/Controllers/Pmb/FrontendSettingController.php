<?php

namespace App\Http\Controllers\Pmb;

use App\Http\Controllers\Controller;
use App\Models\PmbBanner;
use App\Models\PmbSetting;
use App\Services\ActivityNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class FrontendSettingController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('pmb/TampilanDepan/Index', [
            'setting' => PmbSetting::current(),
            'banners' => PmbBanner::orderBy('urutan')->orderBy('id')->get(),
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $setting = PmbSetting::current();

        $data = $request->validate([
            'tahun_pelajaran' => ['required', 'string', 'max:50'],
            'is_open' => ['boolean'],
            'judul_hero' => ['required', 'string', 'max:255'],
            'subjudul_hero' => ['nullable', 'string', 'max:2000'],
            'tata_cara' => ['nullable', 'string', 'max:50000'],
            'persyaratan' => ['nullable', 'string', 'max:50000'],
            'kontak_nama' => ['nullable', 'string', 'max:255'],
            'kontak_wa' => ['nullable', 'string', 'max:30'],
            'kontak_email' => ['nullable', 'email', 'max:255'],
            'kontak_alamat' => ['nullable', 'string', 'max:1000'],
            'popup_aktif' => ['boolean'],
            'popup_judul' => ['nullable', 'string', 'max:255'],
            'popup_isi' => ['nullable', 'string', 'max:50000'],
            'popup_gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'remove_popup_gambar' => ['boolean'],
        ]);

        $payload = collect($data)->except(['popup_gambar', 'remove_popup_gambar'])->all();
        $payload['is_open'] = $request->boolean('is_open');
        $payload['popup_aktif'] = $request->boolean('popup_aktif');
        foreach (['tata_cara', 'persyaratan', 'popup_isi'] as $richField) {
            if (isset($payload[$richField]) && is_string($payload[$richField])) {
                $payload[$richField] = $this->sanitizeRichHtml($payload[$richField]);
            }
        }

        if ($request->boolean('remove_popup_gambar') && $setting->popup_gambar) {
            Storage::disk('public')->delete($setting->popup_gambar);
            $payload['popup_gambar'] = null;
        }

        if ($request->hasFile('popup_gambar')) {
            if ($setting->popup_gambar) {
                Storage::disk('public')->delete($setting->popup_gambar);
            }
            $payload['popup_gambar'] = $request->file('popup_gambar')->store('pmb/popup', 'public');
        }

        $setting->update($payload);

        app(ActivityNotificationService::class)->notifySuperadmins(
            'system_update',
            'Pengaturan Tampilan Depan PMB Diperbarui',
            "Tahun Pelajaran {$setting->tahun_pelajaran} · Status PMB: " . ($setting->is_open ? 'Dibuka' : 'Ditutup'),
            '/pmb/admin/tampilan-depan',
        );

        return back()->with('success', 'Pengaturan tampilan depan PMB berhasil disimpan.');
    }

    public function storeBanner(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'subjudul' => ['nullable', 'string', 'max:255'],
            'gambar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'link_url' => ['nullable', 'string', 'max:255'],
            'urutan' => ['nullable', 'integer', 'min:1', 'max:99'],
            'is_active' => ['boolean'],
        ]);

        $path = $request->file('gambar')->store('pmb/banners', 'public');

        $banner = PmbBanner::create([
            'judul' => trim($data['judul']),
            'subjudul' => filled($data['subjudul'] ?? null) ? trim((string) $data['subjudul']) : null,
            'gambar' => $path,
            'link_url' => filled($data['link_url'] ?? null) ? trim((string) $data['link_url']) : null,
            'urutan' => (int) ($data['urutan'] ?? (PmbBanner::max('urutan') + 1)),
            'is_active' => $request->boolean('is_active', true),
        ]);

        app(ActivityNotificationService::class)->notifySuperadmins(
            'system_update',
            'Banner Tampilan Depan Ditambahkan',
            "Banner baru: {$banner->judul}",
            '/pmb/admin/tampilan-depan',
        );

        return back()->with('success', 'Banner slide berhasil ditambahkan.');
    }

    public function updateBanner(Request $request, PmbBanner $banner): RedirectResponse
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'subjudul' => ['nullable', 'string', 'max:255'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'link_url' => ['nullable', 'string', 'max:255'],
            'urutan' => ['nullable', 'integer', 'min:1', 'max:99'],
            'is_active' => ['boolean'],
        ]);

        $payload = [
            'judul' => trim($data['judul']),
            'subjudul' => filled($data['subjudul'] ?? null) ? trim((string) $data['subjudul']) : null,
            'link_url' => filled($data['link_url'] ?? null) ? trim((string) $data['link_url']) : null,
            'urutan' => (int) ($data['urutan'] ?? $banner->urutan),
            'is_active' => $request->boolean('is_active', true),
        ];

        if ($request->hasFile('gambar')) {
            if ($banner->gambar) {
                Storage::disk('public')->delete($banner->gambar);
            }
            $payload['gambar'] = $request->file('gambar')->store('pmb/banners', 'public');
        }

        $banner->update($payload);

        return back()->with('success', 'Banner slide berhasil diperbarui.');
    }

    public function destroyBanner(PmbBanner $banner): RedirectResponse
    {
        if ($banner->gambar) {
            Storage::disk('public')->delete($banner->gambar);
        }
        $banner->delete();

        return back()->with('success', 'Banner slide berhasil dihapus.');
    }

    private function sanitizeRichHtml(string $html): string
    {
        $clean = strip_tags(
            $html,
            '<p><br><strong><b><em><i><u><s><ol><ul><li><h1><h2><h3><h4><blockquote><a><span>'
        );

        $clean = preg_replace('/\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean) ?? $clean;
        $clean = preg_replace('/javascript\s*:/i', '', $clean) ?? $clean;

        return trim($clean);
    }
}