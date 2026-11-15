<?php

namespace App\Services\Notify;

use App\Mail\KhotaMail;
use App\Models\User;
use App\Services\WhatsApp\Sender;
use Illuminate\Support\Facades\Mail;

/**
 * UPDATE-08 W2 — ONE way to reach someone outside the app: e-mail (our own SMTP mailbox) and WhatsApp Cloud API (only
 * when a number + approved template exist). The UI only offers channels that are configured. Mails are queued.
 */
class Notifier
{
    public function __construct(private Sender $wa) {}

    public static function mailReady(): bool
    {
        return in_array(config('mail.default'), ['smtp', 'array', 'log'], true) && (config('mail.default') !== 'smtp' || filled(config('mail.mailers.smtp.username')));
    }

    /** channels usable for a destination: ['mail' => bool, 'whatsapp' => bool] */
    public function channels(?string $email, ?string $mobile, string $service = 'otp'): array
    {
        return ['mail' => self::mailReady() && filled($email), 'whatsapp' => filled($mobile) && $this->wa->configured($service)];
    }

    public function mail(string $to, string $subject, string $body, ?string $code = null, ?string $button = null, ?string $url = null, ?int $userId = null): void
    {
        Mail::to($to)->queue(new KhotaMail($subject, $body, $code, $button, $url));
        $this->wa->log('mail', 'mail', $userId, null, $to, 'queued');
    }

    /** an optional notice to a user (e-mail if he has one; WhatsApp «alerts» template when configured) */
    public function notice(User $u, string $subject, string $body, ?string $url = null): bool
    {
        $sent = false;
        if (self::mailReady() && filled($u->email)) {
            $this->mail($u->email, $subject, $body, null, $url ? 'افتح «خُطى»' : null, $url, $u->id);
            $sent = true;
        }
        if (filled($u->mobile) && $this->wa->configured('alerts')) {
            $sent = $this->wa->sendTemplate('alerts', $u->mobile, [$subject], $u->id) || $sent;
        }

        return $sent;
    }
}
