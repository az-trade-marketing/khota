<?php

namespace App\Services;

use App\Models\Invite;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Support\Str;

/**
 * One-time invite / reset links (72 h). Token is shown ONCE (in the wa.me message); only its sha256 is stored.
 */
class InviteService
{
    public const HOURS = 72;

    /** @return array{url:string, wa:?string, invite:Invite, text:string} */
    public function issue(User $user, ?User $by = null, string $purpose = 'invite'): array
    {
        // invalidate older open links
        Invite::where('user_id', $user->id)->whereNull('used_at')->update(['expires_at' => now()]);
        $token = Str::random(48);
        $invite = Invite::create([
            'user_id' => $user->id, 'token_hash' => hash('sha256', $token), 'channel' => 'wa_link', 'purpose' => $purpose,
            'created_by' => $by?->id, 'expires_at' => now()->addHours(self::HOURS),
        ]);
        $url = route('invite.show', $token);
        $dar = app(Settings::class)->get('dar_name');
        $text = $purpose === 'reset'
            ? "السلام عليكم {$user->name}،\nده لينك تغيير كلمة السر في «'.\App\Services\Brand::name().'» — {$dar}:\n{$url}\nاللينك صالح ٧٢ ساعة ولمرة واحدة."
            : "السلام عليكم {$user->name}،\nأهلًا بيك في «'.\App\Services\Brand::name().'» — {$dar}.\nافتح اللينك ده واختار كلمة السر بتاعتك:\n{$url}\nبعد كده بتدخل برقم موبايلك. اللينك صالح ٧٢ ساعة ولمرة واحدة.";
        $wa = ($n = Phone::wa($user->mobile)) ? 'https://wa.me/'.$n.'?text='.rawurlencode($text) : null;
        activity('invites')->causedBy($by)->performedOn($user)->withProperties(['purpose' => $purpose])->log('invite issued');

        if (class_exists(\App\Services\WhatsApp\Sender::class)) {
            app(\App\Services\WhatsApp\Sender::class)->sendInviteIfConfigured($user, $url, $purpose);
        }

        return compact('url', 'wa', 'invite', 'text');
    }

    public function find(string $token): ?Invite
    {
        return Invite::where('token_hash', hash('sha256', $token))->first();
    }
}
