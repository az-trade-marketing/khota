<?php

namespace App\Services\Quran;

use App\Models\Child;
use App\Models\User;
use App\Support\GroupContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * UPDATE-08 W7 «علّم ولوّن» — 6 colours of our own (never a publisher's scheme) + an optional short note written by the user.
 * Layers: personal (only me) · group (written by a teacher / manager of that group; seen by its members and its learners,
 * including the child view). No ready-made thematic / tafsir layer (needs a licensed source — Nasser decides later).
 */
class HighlightService
{
    public const COLORS = [1 => 'أصفر', 2 => 'أخضر', 3 => 'أزرق', 4 => 'وردي', 5 => 'برتقالي', 6 => 'بنفسجي'];

    public const MAX_AYAT = 50;

    /** Groups where this user may write the shared layer (teacher / manager there; owner: any). */
    public static function shareGroups(User $u): array
    {
        $ids = GroupContext::isOwner($u) ? [] : DB::table('model_has_roles')->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('model_type', User::class)->where('model_id', $u->id)->whereIn('roles.name', ['teacher', 'admin'])->pluck('model_has_roles.team_id')->filter()->all();
        if (GroupContext::isOwner($u) && GroupContext::id()) {
            $ids[] = GroupContext::id();
        }

        return DB::table('groups')->whereIn('id', array_unique($ids))->where('status', 'active')->where('type', '!=', 'individual')
            ->orderBy('name')->get(['id', 'name'])->map(fn ($g) => ['id' => (int) $g->id, 'name' => $g->name])->all();
    }

    /** Group ids whose shared layer this viewer sees: groups he belongs to + groups of the learners he follows / the child himself. */
    public static function visibleGroups(?User $u, ?Child $kid): array
    {
        if ($kid) {
            return GroupContext::groupsOfChild($kid->id);
        }
        $ids = GroupContext::groupsFor($u);
        $kids = DB::table('guardians')->where('user_id', $u->id)->pluck('child_id');
        if ($kids->isNotEmpty()) {
            $ids = array_merge($ids, DB::table('child_group')->whereIn('child_id', $kids)->pluck('group_id')->map(fn ($i) => (int) $i)->all());
        }

        return array_values(array_unique($ids));
    }

    public function visible(?User $u, ?Child $kid): array
    {
        $groups = self::visibleGroups($u, $kid);
        $names = DB::table('groups')->whereIn('id', $groups)->pluck('name', 'id');

        return DB::table('highlights')->whereNull('deleted_at')
            ->where(fn ($q) => $q->when($u, fn ($w) => $w->where(fn ($x) => $x->where('user_id', $u->id)->whereNull('group_id')))->orWhereIn('group_id', $groups ?: [0]))
            ->orderBy('id')->limit(5000)->get()
            ->map(fn ($h) => ['u' => $h->uuid, 's' => (int) $h->surah_no, 'af' => (int) $h->ayah_from, 'cs' => (int) $h->cs, 'at' => (int) $h->ayah_to,
                'ce' => (int) $h->ce, 'c' => (int) $h->color, 'n' => $h->note, 'g' => $h->group_id ? (int) $h->group_id : null,
                'gn' => $h->group_id ? ($names[$h->group_id] ?? null) : null, 'mine' => $u && (int) $h->user_id === (int) $u->id])->all();
    }

    /** Length of the DISPLAYED text of one ayah (Tanzil text after the basmala offset) — the coordinate space of cs / ce. */
    public static function ayahLen(int $s, int $a): ?int
    {
        $r = DB::table('ayat')->where('surah_no', $s)->where('ayah_no', $a)->first(['text_uthmani', 'text_offset']);

        return $r ? mb_strlen($r->text_uthmani) - (int) $r->text_offset : null;
    }

    public function save(User $u, array $b): string
    {
        $s = (int) ($b['s'] ?? 0);
        [$af, $at, $cs, $ce, $c] = [(int) ($b['af'] ?? 0), (int) ($b['at'] ?? 0), (int) ($b['cs'] ?? -1), (int) ($b['ce'] ?? -1), (int) ($b['c'] ?? 0)];
        $lf = $s >= 1 && $s <= 114 ? self::ayahLen($s, $af) : null;
        $lt = $lf !== null ? self::ayahLen($s, $at) : null;
        if ($lf === null || $lt === null || $at < $af || $at - $af >= self::MAX_AYAT || $cs < 0 || $cs >= $lf || $ce < 1 || $ce > $lt
            || ($af === $at && $ce <= $cs) || ! isset(self::COLORS[$c])) {
            throw ValidationException::withMessages(['range' => 'التحديد مش صحيح.']);
        }
        $g = isset($b['g']) && $b['g'] ? (int) $b['g'] : null;
        if ($g && ! in_array($g, array_column(self::shareGroups($u), 'id'), true)) {
            throw ValidationException::withMessages(['g' => 'مش مسموحلك تشارك مع المجموعة دي.']);
        }
        $note = mb_substr(trim(strip_tags((string) ($b['n'] ?? ''))), 0, 200) ?: null;
        $uuid = isset($b['u']) && Str::isUuid($b['u']) ? $b['u'] : (string) Str::uuid();
        $row = DB::table('highlights')->where('uuid', $uuid)->first();
        if ($row && (int) $row->user_id !== (int) $u->id) {
            throw ValidationException::withMessages(['u' => 'دي مش علامتك.']);
        }
        $vals = ['user_id' => $u->id, 'group_id' => $g, 'surah_no' => $s, 'ayah_from' => $af, 'cs' => $cs, 'ayah_to' => $at, 'ce' => $ce,
            'color' => $c, 'note' => $note, 'deleted_at' => null, 'updated_at' => now()];
        $row ? DB::table('highlights')->where('id', $row->id)->update($vals) : DB::table('highlights')->insert($vals + ['uuid' => $uuid, 'created_at' => now()]);
        if ($g) {
            activity('highlights')->causedBy($u)->withProperties(['uuid' => $uuid, 'group' => $g])->log('group highlight saved');
        }

        return $uuid;
    }

    public function delete(User $u, string $uuid): bool
    {
        $row = DB::table('highlights')->where('uuid', $uuid)->whereNull('deleted_at')->first();
        if (! $row) {
            return false;
        }
        abort_unless((int) $row->user_id === (int) $u->id || GroupContext::isOwner($u), 403);
        DB::table('highlights')->where('id', $row->id)->update(['deleted_at' => now(), 'updated_at' => now()]);

        return true;
    }
}
