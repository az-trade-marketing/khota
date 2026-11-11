<?php

namespace App\Policies;

use App\Models\Child;
use App\Models\Consent;
use App\Models\User;
use App\Services\Settings;
use Illuminate\Database\Eloquent\Builder;

/**
 * Child data scope (CLAUDE.md §3). owner/admin pass via Gate::before.
 * - supervisor: read everything.
 * - teacher: only children of halaqat he teaches (a moved child is out immediately).
 * - parent: only linked children, and only after accepting the privacy notice (consent) for that child.
 * - teach (tasmee, segmentation, goals): halaqa teacher, or guardian with family_teacher=true.
 */
class ChildPolicy
{
    public static function isHalaqaTeacher(User $u, Child $c): bool
    {
        return $c->halaqa_id && $c->halaqa && (int) $c->halaqa->teacher_id === (int) $u->id;
    }

    public static function guardianLink(User $u, Child $c): ?object
    {
        static $cache = [];
        $k = $u->id.':'.$c->id;

        return $cache[$k] ??= \DB::table('guardians')->where('user_id', $u->id)->where('child_id', $c->id)->first() ?: null;
    }

    public static function hasConsent(User $u, Child $c): bool
    {
        return Consent::where('user_id', $u->id)->where('child_id', $c->id)
            ->where('policy_version', (string) app(Settings::class)->get('policy_version'))->exists();
    }

    public function view(User $u, Child $c): bool
    {
        if ($u->hasRole('supervisor')) {
            return true;
        }
        if ($u->hasRole('teacher') && self::isHalaqaTeacher($u, $c)) {
            return true;
        }

        return self::guardianLink($u, $c) !== null && self::hasConsent($u, $c);
    }

    /** Teacher actions: tasmee, segmentation plans/splits, goals, listening tasks. */
    public function teach(User $u, Child $c): bool
    {
        if ($u->hasRole('teacher') && self::isHalaqaTeacher($u, $c)) {
            return true;
        }
        $g = self::guardianLink($u, $c);

        return $g && $g->family_teacher && self::hasConsent($u, $c);
    }

    /** UPDATE-01 W6: goals may be set by admin (Gate::before), the halaqa teacher and ANY guardian of the child (family-mode or not). */
    public function setGoal(User $u, Child $c): bool
    {
        if ($u->hasRole('teacher') && self::isHalaqaTeacher($u, $c)) {
            return true;
        }

        return self::guardianLink($u, $c) !== null && self::hasConsent($u, $c);
    }

    /** «طاعاتي» privacy (UPDATE-01 W7): child (kid session), guardians, the halaqa teacher, admin — NOT supervisors. Teacher sees, does not record. */
    public function viewDeeds(User $u, Child $c): bool
    {
        return ($u->hasRole('teacher') && self::isHalaqaTeacher($u, $c)) || (self::guardianLink($u, $c) !== null && self::hasConsent($u, $c));
    }

    public function recordDeeds(User $u, Child $c): bool
    {
        return self::guardianLink($u, $c) !== null && self::hasConsent($u, $c);
    }

    /** Peer comparison is shown to staff and the child's own guardians (never to children). */
    public function seePeers(User $u, Child $c): bool
    {
        return $this->view($u, $c);
    }

    public function manage(User $u, Child $c): bool
    {
        return $u->can('children.manage');
    }

    /** UPDATE-02 W1: who may add children themselves (members of an onboard group; admins). W2 → sub-group responsible people. */
    public static function canAddChildren(User $u): bool
    {
        return $u->isAdmin() || $u->onboard_group !== null;
    }

    /** Children visible to a user (for lists/switchers). */
    public static function visibleQuery(User $u): Builder
    {
        $q = Child::query();
        if ($u->hasAnyRole(['owner', 'admin', 'supervisor'])) {
            return $q;
        }

        return $q->where(function ($w) use ($u) {
            $w->whereIn('halaqa_id', function ($s) use ($u) {
                $s->select('id')->from('halaqat')->where('teacher_id', $u->id)->whereNull('deleted_at');
            })->orWhereIn('id', function ($s) use ($u) {
                $s->select('child_id')->from('guardians')->where('user_id', $u->id);
            });
        });
    }
}
