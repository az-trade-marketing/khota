<?php

namespace App\Services\WhatsApp;

use App\Models\User;
use App\Models\WhatsappNumber;
use App\Support\Phone;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * WhatsApp Cloud API (Meta) sender — used only when a number assigned to the service + an approved template exist
 * («ربط واتساب»). Otherwise the UI offers a wa.me link. Every send is logged in message_log.
 */
class Sender
{
    public const API = 'https://graph.facebook.com/v21.0';

    public function configured(string $service): bool
    {
        return (bool) WhatsappNumber::for($service);
    }

    /** @param string[] $params template body parameters (in order) */
    public function sendTemplate(string $service, string $toLocal, array $params, ?int $userId = null, ?int $childId = null, ?string $buttonParam = null): bool
    {
        $num = WhatsappNumber::for($service);
        $to = Phone::wa($toLocal);
        if (! $num || ! $to) {
            return false;
        }
        $components = [['type' => 'body', 'parameters' => array_map(fn ($p) => ['type' => 'text', 'text' => (string) $p], $params)]];
        if ($buttonParam !== null) {
            $components[] = ['type' => 'button', 'sub_type' => 'url', 'index' => '0', 'parameters' => [['type' => 'text', 'text' => $buttonParam]]];
        }
        try {
            $res = Http::withToken($num->token)->timeout(15)->post(self::API.'/'.$num->phone_number_id.'/messages', [
                'messaging_product' => 'whatsapp', 'to' => $to, 'type' => 'template',
                'template' => ['name' => $num->templates[$service], 'language' => ['code' => $num->lang ?: 'ar'], 'components' => $components],
            ]);
            $ok = $res->successful();
            $this->log('wa_api', $service, $userId, $childId, $to, $ok ? 'sent' : 'failed', $res->json('messages.0.id'), $ok ? null : mb_substr($res->body(), 0, 500));

            return $ok;
        } catch (\Throwable $e) {
            $this->log('wa_api', $service, $userId, $childId, $to, 'failed', null, $e->getMessage());

            return false;
        }
    }

    public function log(string $channel, string $service, ?int $userId, ?int $childId, ?string $to, string $status, ?string $providerId = null, ?string $error = null): void
    {
        DB::table('message_log')->insert(['channel' => $channel, 'service' => $service, 'user_id' => $userId, 'child_id' => $childId, 'to' => $to,
            'status' => $status, 'provider_id' => $providerId, 'error' => $error, 'by_user_id' => auth()->id(), 'created_at' => now(), 'updated_at' => now()]);
    }

    /** Invite / reset link via the "otp" service template when configured (InviteService hook). */
    public function sendInviteIfConfigured(User $user, string $url, string $purpose): void
    {
        if ($user->mobile && $this->configured('otp')) {
            $this->sendTemplate('otp', $user->mobile, [$user->name, $url], $user->id);
        }
    }
}
