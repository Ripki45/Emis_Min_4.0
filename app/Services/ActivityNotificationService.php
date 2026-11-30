<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\SystemActivityNotification;
use Illuminate\Support\Facades\Notification;

class ActivityNotificationService
{
    public function notifySuperadmins(
        string $category,
        string $title,
        string $description,
        string $href = '/pmb/admin/calon-siswa',
    ): void {
        $admins = User::query()
            ->where('role', User::ROLE_SUPERADMIN)
            ->where('is_active', true)
            ->get();

        if ($admins->isEmpty()) {
            return;
        }

        Notification::send($admins, new SystemActivityNotification(
            category: $category,
            title: $title,
            description: $description,
            href: $href,
        ));
    }

    public function notifySchoolAdmins(
        ?int $masterSchoolId,
        string $category,
        string $title,
        string $description,
        string $href = '/pmb/sekolah/dashboard',
    ): void {
        if (! $masterSchoolId) {
            return;
        }

        $users = User::query()
            ->where('role', User::ROLE_ADMIN_SEKOLAH)
            ->where('master_school_id', $masterSchoolId)
            ->where('is_active', true)
            ->get();

        if ($users->isEmpty()) {
            return;
        }

        Notification::send($users, new SystemActivityNotification(
            category: $category,
            title: $title,
            description: $description,
            href: $href,
        ));
    }

    public function notifyUser(
        ?int $userId,
        string $category,
        string $title,
        string $description,
        string $href = '/pmb/orang-tua/dashboard',
    ): void {
        if (! $userId) {
            return;
        }

        $user = User::query()
            ->where('id', $userId)
            ->where('is_active', true)
            ->first();

        if (! $user) {
            return;
        }

        $user->notify(new SystemActivityNotification(
            category: $category,
            title: $title,
            description: $description,
            href: $href,
        ));
    }
}
