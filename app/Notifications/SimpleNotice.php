<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class SimpleNotice extends Notification
{
    public function __construct(public string $text, public ?string $url = null) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return ['kind' => 'notice', 'text' => $this->text, 'url' => $this->url];
    }
}
