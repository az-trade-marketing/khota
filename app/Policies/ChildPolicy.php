<?php

namespace App\Policies;

use App\Models\Child;
use App\Models\Consent;
use App\Models\User;
use App\Services\Settings;
use App\Support\GroupContext;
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
    /**
     * UPDATE-02 W2: responsible for the child = teacher or responsible person («مسؤول») of a sub-group the child is in,
     * inside the ACTIVE group (any of the child's groups when no group is active, e.g. console).
     */
    public static function isHalaqaTeacher(User $u, Child $c): bool
    {
        $q = \DB::table('child_group')->join('halaqat', 'halaqat.id', '=', 'child_group.halaqa_id')->whereNull('halaqat.deleted_at')
            ->where('child_group.child_id', $c->id);
        if ($gid = GroupContext::id()) {
            $q->where('child_group.group_id', $gid);
        }

        return $q->where(fn ($w) => $w->where('halaqat.teacher_id', $u->id)->orWhereExists(fn ($r) => $r->selectRaw('1')->from('halaqa_responsibles')
            ->whereColumn('halaqa_responsibles.halaqa_id', 'halaqat.id')->where('halaqa_responsibles.user_id', $u->id)))->exists();
    }

    /** Sub-groups (in the active group) this user is responsible for. */
    public static function responsibleHalaqaIds(User $u): array
    {
        return \DB::table('halaqat')->whereNull('deleted_at')->when(GroupContext::id(), fn ($q, $g) => $q->where('group_id', $g))
            ->where(fn ($w) => $w->where('teacher_id', $u->id)->orWhereIn('id', fn ($r) => $r->select('halaqa_id')->from('halaqa_responsibles')->where('user_id', $u->id)))
            ->pluck('id')->all();
    }

    public static function guardianLink(User $u, Child $c): ?object
    {
        return \DB::table('guardians')->where('user_id', $u->id)->where('child_id', $c->id)->first() ?: null;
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
        if (self::isHalaqaTeacher($u, $c)) {
            return true;
        }

        return self::guardianLink($u, $c) !== null && self::hasConsent($u, $c);
    }

    /** UPDATE-05 W2: does the child have a teacher in the active group (a halaqa with a teacher or a teacher-responsible)? */
    public static function hasTeacher(Child $c): bool
    {
        $q = \DB::table('child_group')->join('halaqat', 'halaqat.id', '=', 'child_group.halaqa_id')->whereNull('halaqat.deleted_at')->where('child_group.child_id', $c->id);
        if ($gid = GroupContext::id()) {
            $q->where('child_group.group_id', $gid);
        }

        return $q->where(fn ($w) => $w->whereNotNull('halaqat.teacher_id')->orWhereExists(fn ($r) => $r->selectRaw('1')->from('halaqa_responsibles')
            ->whereColumn('halaqa_responsibles.halaqa_id', 'halaqat.id')->where('halaqa_responsibles.kind', 'teacher')))->exists();
    }

    /**
     * UPDATE-05 W2 «ولي الأمر هو المحفظ»: a guardian teaches his child when the switch is on (guardians.family_teacher)
     * OR AUTOMATICALLY when the child has no teacher in the active group.
     */
    public static function guardianTeaches(User $u, Child $c): bool
    {
        $g = self::guardianLink($u, $c);

        return $g && self::hasConsent($u, $c) && ($g->family_teacher || ! self::hasTeacher($c));
    }

    /** Teacher actions: tasmee + scoring, segmentation plans/splits, goals, listening tasks, reviews, reports, prior balance. */
    public function teach(User $u, Child $c): bool
    {
        return self::isHalaqaTeacher($u, $c) || self::guardianTeaches($u, $c);
    }

    /** UPDATE-01 W6: goals may be set by admin (Gate::before), the halaqa teacher and ANY guardian of the child (family-mode or not). */
    public function setGoal(User $u, Child $c): bool
    {
        if (self::isHalaqaTeacher($u, $c)) {
            return true;
        }

        return self::guardianLink($u, $c) !== null && self::hasConsent($u, $c);
    }

    /** «طاعاتي» privacy (UPDATE-01 W7): child (kid session), guardians, the halaqa teacher, admin — NOT supervisors. Teacher sees, does not record. */
    public function viewDeeds(User $u, Child $c): bool
    {
        return self::isHalaqaTeacher($u, $c) || (self::guardianLink($u, $c) !== null && self::hasConsent($u, $c));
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
        return $u->isAdmin() || self::responsibleHalaqaIds($u) !== [];
    }

    /** Children visible to a user (for lists/switchers). */
    public static function visibleQuery(User $u): Builder
    {
        $q = Child::query();
        if ($u->hasAnyRole(['owner', 'admin', 'supervisor'])) {
            return $q;
        }

        $mine = self::responsibleHalaqaIds($u);

        return $q->where(function ($w) use ($u, $mine) {
            $w->whereIn('id', function ($s) use ($mine) {
                $s->select('child_id')->from('child_group')->whereIn('halaqa_id', $mine ?: [0])
                    ->when(GroupContext::id(), fn ($q, $g) => $q->where('group_id', $g));
            })->orWhereIn('id', function ($s) use ($u) {
                $s->select('child_id')->from('guardians')->where('user_id', $u->id);
            });
        });
    }
}
