<?php

namespace App\Services;

use App\Models\User;
use App\Support\GroupContext;
use App\Support\Phone;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Onboarding without email: name + Egyptian mobile → user + one-time invite link (CLAUDE.md §3). */
class PeopleService
{
    public function __construct(private InviteService $invites) {}

    /** @return array{user:User, invite:array, created:bool} */
    public function createWithInvite(string $name, string $mobileRaw, string $role, User $by, ?string $email = null): array
    {
        $mobile = Phone::normalize($mobileRaw);
        if (! $mobile) {
            throw ValidationException::withMessages(['mobile' => 'رقم الموبايل مش صحيح (لازم رقم مصري ١١ رقم يبدأ بـ 010 أو 011 أو 012 أو 015).']);
        }
        $user = User::where('mobile', $mobile)->first();
        if (! $user && ($other = User::withoutGlobalScopes()->where('mobile', $mobile)->first())) {
            // UPDATE-02 W2 multi-membership: an account from another group JOINS this group with the given role.
            // Never a password-reset link here (the inviting manager would see it → cross-group takeover).
            $other->assignRole($role);
            $g = GroupContext::group();
            $text = "السلام عليكم {$other->name}،\nاتضفت لمجموعة «".($g?->name ?? '').'» في «'.Brand::name()."».\nادخل بنفس حسابك (رقم موبايلك وكلمة السر بتاعتك) من: ".route('login')."\nولو عندك أكتر من مجموعة، اختار المجموعة من القائمة.";
            $wa = ($n = Phone::wa($other->mobile)) ? 'https://wa.me/'.$n.'?text='.rawurlencode($text) : null;
            activity('groups')->causedBy($by)->performedOn($other)->withProperties(['group' => $g?->id, 'role' => $role])->log('existing account joined the group');

            return ['user' => $other, 'invite' => ['url' => route('login'), 'wa' => $wa, 'invite' => null, 'text' => $text], 'created' => false, 'joined' => true];
        }
        $created = false;
        if (! $user) {
            $user = User::create(['name' => trim($name), 'mobile' => $mobile, 'email' => $email ? mb_strtolower($email) : null, 'password' => Str::random(40)]);
            $created = true;
        }
        $user->assignRole($role);

        return ['user' => $user, 'invite' => $this->invites->issue($user, $by, $created ? 'invite' : 'reset'), 'created' => $created];
    }
}
