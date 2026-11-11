<?php

namespace App\Services;

use App\Models\User;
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
        if (! $user && User::withoutGlobalScopes()->where('mobile', $mobile)->exists()) {
            // UPDATE-02: the number belongs to an account in another (isolated) group
            throw ValidationException::withMessages(['mobile' => 'الرقم ده مستخدم في حساب تاني.']);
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
