<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ResearchNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $eventKey,
        public readonly string $title,
        public readonly string $message,
        public readonly ?int $brandId = null,
        public readonly ?string $actionUrl = null
    ) {}

    /**
     * @return list<string>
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
            'event_key' => $this->eventKey,
            'title' => $this->title,
            'message' => $this->message,
            'brand_id' => $this->brandId,
            'action_url' => $this->actionUrl,
        ];
    }
}
