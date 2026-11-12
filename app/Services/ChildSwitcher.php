<?php

namespace App\Services;

use App\Models\Halaqa;
use App\Models\User;
use App\Policies\ChildPolicy;
use App\Services\Individual\IndividualAccount;
use App\Support\GroupContext;

/** Groups for the header child switcher: «أنا» (own record, UPDATE-04 W4) first, "حلقة X" per taught halaqa, "أولادي" for guardian links. */
class ChildSwitcher
{
    public static function groups(User $u): array
    {
        $self = IndividualAccount::selfChild($u);
        $groups = $self ? [['label' => 'أنا', 'children' => collect([$self]), 'self' => true]] : [];
        // in my private personal group, my children / halaqat still come from my main group (tapping one follows it there)
        $gid = GroupContext::id();
        if (GroupContext::group()?->type === 'individual' && ! $u->pref('individual')) {
            $gid = IndividualAccount::mainGroupId($u) ?? $gid;
        }

        return array_merge($groups, GroupContext::run($gid, function () use ($u, $self) {
            $out = [];
            // halaqat he teaches OR is responsible for (UPDATE-02 co-teachers) — not only halaqat.teacher_id
            if ($ids = ChildPolicy::responsibleHalaqaIds($u)) {
                foreach (Halaqa::whereIn('id', $ids)->where('active', true)->orderBy('name')->with(['children' => fn ($q) => $q->where('status', 'active')->orderBy('name')->with('halaqa.teacher')])->get() as $h) {
                    $kids = $h->children->reject(fn ($c) => $self && $c->id === $self->id)->values();
                    if ($kids->isNotEmpty()) {
                        $out[] = ['label' => $h->name, 'children' => $kids];
                    }
                }
            }
            $mine = $u->guardianOf()->with('halaqa.teacher')->orderBy('name')->get()->reject(fn ($c) => $self && $c->id === $self->id)->values();
            if ($mine->isNotEmpty()) {
                $out[] = ['label' => 'أولادي', 'children' => $mine];
            }

            return $out;
        }));
    }
}
