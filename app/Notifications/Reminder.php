<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

/** UPDATE-03 W5: ONE bundled reminder → web push (browser + installed PWA) + the in-app bell list. */
class Reminder extends Notification
{
    public function __construct(public string $title, public string $body, public string $url, public bool $push = true) {}

    public function via($notifiable): array
    {
        return $this->push && $notifiable->pushSubscriptions()->exists() ? ['database', WebPushChannel::class] : ['database'];
    }

    public function toArray($notifiable): array
    {
        return ['text' => $this->title.' — '.$this->body, 'url' => $this->url, 'kind' => 'reminder'];
    }

    public function toWebPush($notifiable, $notification): WebPushMessage
    {
        return (new WebPushMessage)->title($this->title)->body($this->body)->icon('/icons/icon-192.png')->badge('/icons/icon-192.png')
            ->lang('ar')->dir('rtl')->tag('khota-reminder')->renotify(true)->vibrate([120, 60, 120, 60, 260])
            ->data(['url' => $this->url])->options(['TTL' => 3600, 'urgency' => 'normal']);
    }
}
