<?php

namespace App\Services\Auth;

use App\Services\Notify\Notifier;
use App\Services\WhatsApp\Sender;
use App\Support\Phone;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/**
 * UPDATE-08 W2 one-time codes: 6 digits, 5 minutes, 5 tries, one live code per destination + purpose, rate limits
 * (3 per destination / 15 min, 10 per IP / hour). Channels: e-mail now; WhatsApp «otp» template when configured.
 * Tests use the «fake» channel (config khota.otp_fake) — the code is then readable from fakeLast().
 */
class OtpService
{
    public const TTL = 300;

    public const TRIES = 5;

    private static ?string $fakeLast = null;

    public function __construct(private Notifier $notify, private Sender $wa) {}

    public static function dest(string $raw): string
    {
        $raw = trim($raw);

        return str_contains($raw, '@') ? mb_strtolower($raw) : (Phone::normalize($raw) ?? $raw);
    }

    /** @return array{ok: bool, error?: string, channel?: string} */
    public function send(string $purpose, string $destination, string $channel, ?int $userId = null, ?string $ip = null): array
    {
        $dest = self::dest($destination);
        $kDest = 'otp:'.$purpose.':'.$dest;
        $kIp = 'otp-ip:'.($ip ?? '-');
        if (RateLimiter::tooManyAttempts($kDest, 3) || RateLimiter::tooManyAttempts($kIp, 10)) {
            return ['ok' => false, 'error' => 'طلبت رموز كتير — استنى شوية وجرّب تاني.'];
        }
        RateLimiter::hit($kDest, 900);
        RateLimiter::hit($kIp, 3600);
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        DB::table('otp_codes')->where('purpose', $purpose)->where('destination', $dest)->whereNull('used_at')->update(['used_at' => now()]); // one live code
        DB::table('otp_codes')->insert(['purpose' => $purpose, 'destination' => $dest, 'channel' => $channel, 'code_hash' => Hash::make($code), 'user_id' => $userId,
            'expires_at' => now()->addSeconds(self::TTL), 'ip' => $ip, 'created_at' => now(), 'updated_at' => now()]);
        $what = ['reset' => 'رمز تغيير كلمة السر', 'signup' => 'رمز تأكيد التسجيل', 'delete' => 'رمز تأكيد حذف الحساب'][$purpose] ?? 'رمز التحقق';
        if (config('khota.otp_fake') || $channel === 'fake') {
            self::$fakeLast = $code;

            return ['ok' => true, 'channel' => 'fake'];
        }
        if ($channel === 'mail' && str_contains($dest, '@') && Notifier::mailReady()) {
            $this->notify->mail($dest, $what.' — خُطى', "ده {$what} بتاعك في «خُطى».\nلو مش إنت اللي طلبته، تجاهل الرسالة دي.", $code, null, null, $userId);

            return ['ok' => true, 'channel' => 'mail'];
        }
        if ($channel === 'whatsapp' && ! str_contains($dest, '@') && $this->wa->configured('otp')) {
            return ['ok' => $this->wa->sendTemplate('otp', $dest, [$code], $userId, null, $code), 'channel' => 'whatsapp'];
        }

        return ['ok' => false, 'error' => 'الطريقة دي مش متاحة دلوقتي.'];
    }

    /** true once (the code is consumed); counts tries */
    public function verify(string $purpose, string $destination, string $code): bool
    {
        $row = DB::table('otp_codes')->where('purpose', $purpose)->where('destination', self::dest($destination))->whereNull('used_at')
            ->where('expires_at', '>', now())->latest('id')->first();
        if (! $row || $row->attempts >= self::TRIES) {
            return false;
        }
        DB::table('otp_codes')->where('id', $row->id)->increment('attempts');
        $ok = Hash::check(preg_replace('/\D/', '', \App\Support\Ar::toWestern($code)), $row->code_hash);
        if ($ok) {
            DB::table('otp_codes')->where('id', $row->id)->update(['used_at' => now(), 'updated_at' => now()]);
        }

        return $ok;
    }

    public static function fakeLast(): ?string
    {
        return self::$fakeLast;
    }
}
