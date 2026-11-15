<?php

namespace App\Services\Kid;

use App\Models\Child;
use App\Models\User;
use App\Notifications\TasmeeReady;
use App\Services\Settings;
use App\Support\GroupContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * UPDATE-08 W4 «حساب الطفل»: the child signs in with a username + 4-digit PIN, or by scanning a QR the adult shows /
 * prints (rotatable, revocable). The device then stays signed in (long-lived cookie) until the adult revokes it.
 * The child can never change plans / goals / splits / scores: every child mark or recording goes to the responsible
 * adults («محتاج مراجعة» + push).
 */
class KidAccount
{
    public const COOKIE = 'khota_kid';

    public const COOKIE_DAYS = 180;

    public const USERNAME = '/^[a-z][a-z0-9_.]{2,19}$/';

    /** The child's own group (for its settings) — the first group it belongs to. */
    public static function groupId(Child $c): ?int
    {
        return GroupContext::groupsOfChild($c->id)[0] ?? null;
    }

    /** Group setting «علامة الطفل محتاجة تأكيد» (default on). */
    public static function needsConfirm(Child $c): bool
    {
        return (bool) GroupContext::run(self::groupId($c), fn () => (new Settings)->get('kid_marks_need_confirm', true));
    }

    /** Responsible adults: guardians (not the learner himself) + the teachers of the child's halaqat. */
    public static function adults(Child $c): array
    {
        return DB::table('guardians')->where('child_id', $c->id)->where('relation', '!=', 'self')->pluck('user_id')
            ->merge(DB::table('child_group')->join('halaqat', 'halaqat.id', '=', 'child_group.halaqa_id')->where('child_group.child_id', $c->id)->pluck('halaqat.teacher_id'))
            ->merge($c->halaqa_id ? DB::table('halaqat')->where('id', $c->halaqa_id)->pluck('teacher_id') : [])
            ->filter()->map(fn ($i) => (int) $i)->unique()->values()->all();
    }

    /** The adult a child's recording is filed under (the existing review flow needs a user): primary guardian, else teacher. */
    public static function responsible(Child $c): ?User
    {
        $id = DB::table('guardians')->where('child_id', $c->id)->where('relation', '!=', 'self')->orderByDesc('is_primary')->orderByDesc('family_teacher')->orderBy('id')->value('user_id')
            ?? ($c->halaqa_id ? DB::table('halaqat')->where('id', $c->halaqa_id)->value('teacher_id') : null)
            ?? self::adults($c)[0] ?? null;

        return $id ? User::withoutGlobalScopes()->find($id) : null;
    }

    public static function notifyAdults(Child $c, string $title, string $body, string $url): void
    {
        foreach (User::withoutGlobalScopes()->whereIn('id', self::adults($c))->where('is_active', true)->get() as $u) {
            $u->notify(new TasmeeReady($title, $body, $url));
        }
    }

    /**
     * A new QR token: looked up by its hash; an encrypted copy lets the adult show / print the same QR again.
     * Rotating invalidates every device signed in by the old one.
     */
    public static function issueToken(Child $c): string
    {
        $t = Str::random(40);
        $c->forceFill(['kid_token_hash' => hash('sha256', $t), 'prefs' => array_merge($c->prefs ?? [], ['kid_qr' => encrypt($t)])])->save();

        return $t;
    }

    public static function revokeToken(Child $c): void
    {
        $p = $c->prefs ?? [];
        unset($p['kid_qr']);
        $c->forceFill(['kid_token_hash' => null, 'prefs' => $p])->save();
    }

    public static function token(Child $c): ?string
    {
        try {
            return $c->kid_token_hash && ! empty($c->prefs['kid_qr']) ? decrypt($c->prefs['kid_qr']) : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public static function qrSvg(string $token): string
    {
        return (string) \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(240)->margin(1)->errorCorrection('M')->generate(route('kid.qr', $token));
    }

    /** Who may manage the child account: a consenting guardian, the teacher, a group manager (Gate::before for owner). */
    public static function canManage(User $u, Child $c): bool
    {
        return ! $c->self_user_id && ((\App\Policies\ChildPolicy::guardianLink($u, $c) !== null && \App\Policies\ChildPolicy::hasConsent($u, $c)) || $u->can('teach', $c) || $u->isAdmin());
    }

    public static function byToken(?string $t): ?Child
    {
        if (! $t || strlen($t) < 20 || strlen($t) > 80) {
            return null;
        }

        return Child::withoutGlobalScopes()->whereNull('deleted_at')->where('kid_account', true)->where('kid_token_hash', hash('sha256', $t))->first();
    }

    /** Device cookie value: child id + a hash bound to the current PIN / token, so a PIN reset or revoke signs every device out. */
    public static function deviceValue(Child $c): string
    {
        return $c->id.'|'.hash_hmac('sha256', $c->id.'|'.$c->child_pin_hash.'|'.$c->kid_token_hash, (string) config('app.key'));
    }

    public static function fromDevice(?string $v): ?Child
    {
        if (! $v || ! str_contains($v, '|')) {
            return null;
        }
        [$id] = explode('|', $v, 2);
        $c = Child::withoutGlobalScopes()->whereNull('deleted_at')->where('kid_account', true)->find((int) $id);

        return $c && hash_equals(self::deviceValue($c), $v) ? $c : null;
    }

    public static function normalizeUsername(string $u): string
    {
        return mb_strtolower(trim(\App\Support\Ar::toWestern($u)));
    }

    public static function setPin(Child $c, string $pin): void
    {
        $c->forceFill(['child_pin_hash' => Hash::make($pin)])->save();
    }
}
