<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

/** UPDATE-05 W3: «نتيجة التسميع جاهزة» / «تسميع محتاج مراجعة» — in-app bell + web push when this user has a subscription. */
class TasmeeReady extends Notification
{
    public function __construct(public string $title, public string $body, public string $url) {}

    public function via($notifiable): array
    {
        return method_exists($notifiable, 'pushSubscriptions') && $notifiable->pushSubscriptions()->exists() ? ['database', WebPushChannel::class] : ['database'];
    }

    public function toArray($notifiable): array
    {
        return ['text' => $this->title.' — '.$this->body, 'url' => $this->url, 'kind' => 'voice'];
    }

    public function toWebPush($notifiable, $notification): WebPushMessage
    {
        return (new WebPushMessage)->title($this->title)->body($this->body)->icon('/icons/icon-192.png')->badge('/icons/icon-192.png')
            ->lang('ar')->dir('rtl')->tag('khota-voice')->data(['url' => $this->url])->options(['TTL' => 86400, 'urgency' => 'normal']);
    }
}
