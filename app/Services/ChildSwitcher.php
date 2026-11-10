<?php

namespace App\Services;

use App\Models\Child;
use App\Models\User;

/** Groups for the header child switcher: "حلقة X" per taught halaqa, "أولادي" for guardian links. */
class ChildSwitcher
{
    public static function groups(User $u): array
    {
        $groups = [];
        if ($u->hasRole('teacher')) {
            foreach ($u->halaqat()->where('active', true)->with(['children' => fn ($q) => $q->where('status', 'active')->orderBy('name')->with('halaqa.teacher')])->get() as $h) {
                if ($h->children->isNotEmpty()) {
                    $groups[] = ['label' => $h->name, 'children' => $h->children];
                }
            }
        }
        $mine = $u->guardianOf()->with('halaqa.teacher')->orderBy('name')->get();
        if ($mine->isNotEmpty()) {
            $groups[] = ['label' => 'أولادي', 'children' => $mine];
        }

        return $groups;
    }
}
