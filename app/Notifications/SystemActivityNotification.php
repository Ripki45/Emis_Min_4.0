<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class SystemActivityNotification extends Notification
{
    public function __construct(
        public readonly string $category,
        public readonly string $title,
        public readonly string $description,
        public readonly string $href = '/dashboard',
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'category' => $this->category,
            'title' => $this->title,
            'description' => $this->description,
            'href' => $this->href,
        ];
    }
}
