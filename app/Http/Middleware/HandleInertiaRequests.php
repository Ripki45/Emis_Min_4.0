<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'madrasah' => fn () => \App\Models\MadrasahProfile::first(),
            'notifications' => function () use ($request) {
                $user = $request->user();
                if (! $user) {
                    return ['unread_count' => 0, 'items' => []];
                }

                return [
                    'unread_count' => $user->unreadNotifications()->count(),
                    'items' => $user->notifications()
                        ->latest()
                        ->take(15)
                        ->get()
                        ->map(fn (DatabaseNotification $item) => [
                            'id' => $item->id,
                            'category' => (string) ($item->data['category'] ?? 'system_update'),
                            'title' => (string) ($item->data['title'] ?? 'Pembaruan Sistem'),
                            'description' => (string) ($item->data['description'] ?? ''),
                            'href' => (string) ($item->data['href'] ?? '/dashboard'),
                            'time' => $item->created_at?->locale('id')->diffForHumans() ?? '',
                            'read' => $item->read_at !== null,
                        ])
                        ->values()
                        ->all(),
                ];
            },
        ];
    }
}
