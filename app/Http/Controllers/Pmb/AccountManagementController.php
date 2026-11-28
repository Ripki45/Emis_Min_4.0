<?php

namespace App\Http\Controllers\Pmb;

use App\Http\Controllers\Controller;
use App\Models\MasterSchool;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AccountManagementController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('search'));
        $role = (string) $request->string('role', 'all');
        $schoolId = (string) $request->string('school_id', 'all');

        $query = User::query()
            ->with(['masterSchool:id,nama_sekolah,jenjang', 'pmbRegistration:id,parent_user_id,no_pendaftaran,nama']);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%");
            });
        }

        if ($role !== '' && $role !== 'all') {
            $query->where('role', $role);
        }

        if ($schoolId !== '' && $schoolId !== 'all') {
            $query->where('master_school_id', (int) $schoolId);
        }

        $users = $query
            ->orderByRaw("CASE role WHEN 'superadmin' THEN 1 WHEN 'admin_sekolah' THEN 2 ELSE 3 END")
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $schools = MasterSchool::query()
            ->where('is_active', true)
            ->orderBy('nama_sekolah')
            ->get(['id', 'nama_sekolah', 'jenjang', 'npsn']);

        return Inertia::render('pmb/Akun/Index', [
            'users' => $users,
            'schools' => $schools,
            'currentUserId' => $request->user()?->id,
            'filters' => [
                'search' => $search,
                'role' => $role,
                'school_id' => $schoolId,
            ],
            'stats' => [
                'total' => User::count(),
                'superadmin' => User::where('role', User::ROLE_SUPERADMIN)->count(),
                'admin_sekolah' => User::where('role', User::ROLE_ADMIN_SEKOLAH)->count(),
                'orang_tua' => User::where('role', User::ROLE_ORANG_TUA)->count(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'username' => ['nullable', 'string', 'max:50', 'unique:users,username'],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'master_school_id' => [
                Rule::requiredIf(fn () => $request->input('role') === User::ROLE_ADMIN_SEKOLAH),
                'nullable',
                'integer',
                'exists:master_schools,id',
            ],
            'password' => ['required', 'string', 'min:6', 'max:100'],
            'is_active' => ['boolean'],
        ], [
            'master_school_id.required' => 'Sekolah Asal wajib dipilih untuk akun Admin Sekolah.',
        ]);

        User::create([
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
            'username' => filled($data['username'] ?? null) ? trim((string) $data['username']) : null,
            'role' => $data['role'],
            'master_school_id' => $data['role'] === User::ROLE_ADMIN_SEKOLAH ? $data['master_school_id'] : null,
            'password' => Hash::make($data['password']),
            'is_active' => $request->boolean('is_active', true),
            'email_verified_at' => now(),
        ]);

        return back()->with('success', "Akun {$data['name']} berhasil dibuat.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'username' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('users', 'username')->ignore($user->id),
            ],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'master_school_id' => [
                Rule::requiredIf(fn () => $request->input('role') === User::ROLE_ADMIN_SEKOLAH),
                'nullable',
                'integer',
                'exists:master_schools,id',
            ],
            'password' => ['nullable', 'string', 'min:6', 'max:100'],
            'is_active' => ['boolean'],
        ], [
            'master_school_id.required' => 'Sekolah Asal wajib dipilih untuk akun Admin Sekolah.',
        ]);

        $isSelf = $request->user()?->id === $user->id;

        $payload = [
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
            'username' => filled($data['username'] ?? null) ? trim((string) $data['username']) : null,
            'role' => $isSelf ? $user->role : $data['role'],
            'master_school_id' => (! $isSelf && $data['role'] === User::ROLE_ADMIN_SEKOLAH)
                ? $data['master_school_id']
                : ($isSelf ? $user->master_school_id : null),
            'is_active' => $isSelf ? true : $request->boolean('is_active', true),
        ];

        if (filled($data['password'] ?? null)) {
            $payload['password'] = Hash::make($data['password']);
        }

        $user->update($payload);

        return back()->with('success', "Akun {$user->name} berhasil diperbarui.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($request->user()?->id === $user->id) {
            return back()->withErrors(['account' => 'Tidak dapat menghapus akun yang sedang digunakan login.']);
        }

        $nama = $user->name;
        $user->delete();

        return back()->with('success', "Akun {$nama} berhasil dihapus.");
    }

    public function bulkAction(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', Rule::in(['delete', 'activate', 'deactivate'])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:users,id'],
        ]);

        $selfId = $request->user()?->id;
        $targetIds = collect($validated['ids'])
            ->filter(fn ($id) => (int) $id !== (int) $selfId)
            ->values()
            ->all();

        if (count($targetIds) === 0) {
            return back()->withErrors(['account' => 'Tidak ada akun valid yang dipilih (akun aktif sendiri tidak dapat diproses).']);
        }

        $count = match ($validated['action']) {
            'delete' => User::whereIn('id', $targetIds)->delete(),
            'activate' => User::whereIn('id', $targetIds)->update(['is_active' => true]),
            'deactivate' => User::whereIn('id', $targetIds)->update(['is_active' => false]),
        };

        $label = match ($validated['action']) {
            'delete' => 'dihapus',
            'activate' => 'diaktifkan',
            'deactivate' => 'dinonaktifkan',
        };

        return back()->with('success', "{$count} akun berhasil {$label}.");
    }
}