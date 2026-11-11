<?php

namespace App\Support;

use App\Models\Group;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * UPDATE-02 W2 per-group configuration with platform defaults (group_id NULL).
 *  - rubric (age_bands, eval_components, eval_levels): a group uses its OWN rows once it has any (copy-on-write on first edit), else the defaults.
 *  - deed items: defaults are shared (children's deed logs point at them); a group hides defaults (group setting
 *    `deed_items_hidden`) and adds its own rows (group_id = group).
 */
class GroupConfig
{
    public const RUBRIC = ['age_bands', 'eval_components', 'eval_levels'];

    public static function table(string $t, ?int $gid = null): Builder
    {
        $gid ??= GroupContext::id();
        $own = $gid && DB::table($t)->where('group_id', $gid)->exists();

        return $own ? DB::table($t)->where('group_id', $gid) : DB::table($t)->whereNull('group_id');
    }

    /** Copy the defaults into the group (once) so the manager edits the group's own rubric. Returns old→new id map. */
    public static function ensureOwn(string $t, int $gid): array
    {
        if (DB::table($t)->where('group_id', $gid)->exists()) {
            return [];
        }
        $map = [];
        foreach (DB::table($t)->whereNull('group_id')->orderBy('id')->get() as $r) {
            $row = (array) $r;
            $old = $row['id'];
            unset($row['id']);
            $map[$old] = DB::table($t)->insertGetId(['group_id' => $gid, 'created_at' => now(), 'updated_at' => now()] + $row);
        }

        return $map;
    }

    /** Deed items visible in a group: defaults not hidden by the group + the group's own items. */
    public static function deedItems(?int $gid = null): Builder
    {
        $gid ??= GroupContext::id();
        $hidden = $gid ? (array) (Group::find($gid)?->setting('deed_items_hidden', []) ?? []) : [];

        return DB::table('deed_items')->where(fn ($q) => $q->where(fn ($w) => $w->whereNull('group_id')->whereNotIn('id', $hidden ?: [0]))
            ->when($gid, fn ($w) => $w->orWhere('group_id', $gid)));
    }
}
