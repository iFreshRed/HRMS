<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Notification;
use InvalidArgumentException;

class InAppNotification extends Notification
{
    public function __construct(
        private readonly string $title,
        private readonly string $message,
        private readonly string $category,
        private readonly string $url,
        private readonly string $eventKey,
    ) {}

    public function via(mixed $notifiable): array
    {
        $this->ensureUser($notifiable);

        return ['database'];
    }

    /**
     * @return array<string, string>
     */
    public function toDatabase(mixed $notifiable): array
    {
        $this->ensureUser($notifiable);

        return [
            'title' => $this->title,
            'message' => $this->message,
            'category' => $this->category,
            'url' => $this->url,
            'event_key' => $this->eventKey,
        ];
    }

    private function ensureUser(mixed $notifiable): void
    {
        if (! $notifiable instanceof User) {
            throw new InvalidArgumentException('In-app notifications require a user account.');
        }
    }
}
