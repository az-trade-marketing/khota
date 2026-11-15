<?php

namespace App\Services\Kid;

use App\Models\Child;
use App\Models\GradeScale;
use App\Models\Group;
use App\Notifications\SimpleNotice;
use App\Services\Memory\MapData;
use App\Services\Plan\Calendar;
use App\Services\Quran\QuranRepo;
use App\Services\Settings;
use App\Support\Ar;
use App\Support\GroupContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * UPDATE-07 W5 «أوسمة خُطى» + certificates. check($child) runs after a recitation / plan mark and nightly: newly earned
 * medals → child_medals + a certificate; newly completed surahs / juz / the whole Quran → a certificate. Everything counts
 * only what was memorised IN Khota (prior balance never earns anything). Every issue notifies the guardians + teacher.
 */
class MedalService
{
    public function __construct(private MapData $map, private QuranRepo $quran) {}

    /** catalogue: config + owner overrides (platform) + group-manager overrides (texts, on/off) */
    public static function catalogue(?int $groupId = null): array
    {
        $groupId ??= GroupContext::id();
        $list = config('medals.list');
        $platform = (array) GroupContext::run(null, fn () => (new Settings)->get('medal_overrides', []));
        $group = $groupId ? (array) (Group::find($groupId)?->setting('medal_overrides', []) ?? []) : [];
        foreach ($list as $k => &$m) {
            foreach ([$platform[$k] ?? [], $group[$k] ?? []] as $o) {
                foreach (['name', 'desc'] as $f) {
                    if (! empty($o[$f])) {
                        $m[$f] = mb_substr((string) $o[$f], 0, 60);
                    }
                }
                if (array_key_exists('enabled', $o)) {
                    $m['enabled'] = (bool) $o['enabled'];
                }
            }
            $m['enabled'] ??= true;
            $m['key'] = $k;
        }

        return $list;
    }

    /** facts used by the rules (one pass) */
    private function facts(Child $c): array
    {
        $all = $this->map->all($c);
        $earned = fn ($g) => $g['status'] === 'memorised' && empty($g['prior']);
        $complete = [];
        foreach ($all as $s => $segs) {
            if ($segs && collect($segs)->every($earned)) {
                $complete[] = (int) $s;
            }
        }
        $memSegs = collect($all)->flatten(1)->filter($earned);

        return ['complete' => $complete, 'mem' => $memSegs, 'streak' => $this->streak($c)];
    }

    /** consecutive memorisation days (from the learner's own days) with a recitation or a plan step marked */
    public function streak(Child $c, ?Carbon $today = null): int
    {
        $today = ($today ?? now())->copy()->startOfDay();
        $from = $today->copy()->subDays(120);
        $days = DB::table('recitations')->where('child_id', $c->id)->where('recorded_at', '>=', $from)->selectRaw('DATE(recorded_at) d')->distinct()->pluck('d')
            ->merge(DB::table('plan_marks')->where('child_id', $c->id)->whereNull('undone_at')->where('day', '>=', $from->toDateString())
                ->when(\App\Services\Kid\KidAccount::needsConfirm($c), fn ($q) => $q->where(fn ($w) => $w->whereNull('marked_role')->orWhere('marked_role', '!=', 'child')->orWhereNotNull('confirmed_at'))) // UPDATE-08 W4
                ->pluck('day'))
            ->map(fn ($d) => substr((string) $d, 0, 10))->flip();
        $n = 0;
        $d = $today->copy();
        if (! isset($days[$d->toDateString()])) {
            $d->subDay(); // today not done yet does not break it
        }
        for ($i = 0; $i < 120; $i++, $d->subDay()) {
            if (! Calendar::isWorking($c, $d)) {
                continue;
            }
            if (! isset($days[$d->toDateString()])) {
                break;
            }
            $n++;
        }

        return $n;
    }

    /** [done, current, target, hint] per medal for the learner page («فاضلك ٣ سور على حافظ جزء عمّ») */
    public function progress(Child $c): array
    {
        $f = $this->facts($c);
        $got = DB::table('child_medals')->where('child_id', $c->id)->pluck('awarded_at', 'medal_key');
        $out = [];
        foreach (self::catalogue() as $k => $m) {
            if (! $m['enabled'] && ! isset($got[$k])) {
                continue;
            }
            [$cur, $target, $unit] = match ($m['rule']) {
                'first_surah' => [min(1, count($f['complete'])), 1, 'سورة'],
                'streak' => [min($f['streak'], (int) $m['value']), (int) $m['value'], 'يوم'],
                'perfect' => [$this->perfectExists($c) ? 1 : 0, 1, 'تسميع'],
                'juz' => [count(array_intersect($this->quran->surahsInJuz((int) $m['value']), $f['complete'])), count($this->quran->surahsInJuz((int) $m['value'])), 'سورة'],
                'retention' => [$this->retentionDays($c), (int) $m['value'], 'يوم'],
                'khatm' => [count($f['complete']), 114, 'سورة'],
                default => [0, 1, ''],
            };
            $left = max(0, $target - $cur);
            $out[$k] = $m + ['earned' => isset($got[$k]), 'at' => $got[$k] ?? null, 'cur' => $cur, 'target' => $target,
                'hint' => isset($got[$k]) ? null : ($left ? 'فاضلك '.Ar::digits($left).' '.$unit.' على «'.$m['name'].'»' : 'قربت جدًا!')];
        }

        return $out;
    }

    private function perfectExists(Child $c): bool
    {
        return DB::table('recitations')->where('child_id', $c->id)->where('final_score', '>=', 10)
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('recitation_errors')->whereColumn('recitation_errors.recitation_id', 'recitations.id'))->exists();
    }

    private function retentionDays(Child $c): int
    {
        $since = $c->prefs['retention_since'] ?? null;

        return $since ? (int) Carbon::parse($since)->diffInDays(now()) : 0;
    }

    /** award + issue everything newly earned. Returns the names of new medals / certificates. */
    public function check(Child $c): array
    {
        $f = $this->facts($c);
        // «ثبات الحفظ»: all memorised (≥ 5 parts) strong (≥ 0.8) — the clock starts the day it holds and resets when it breaks
        $strong = $f['mem']->count() >= 5 && $f['mem']->every(fn ($g) => ($g['s'] ?? 0) >= 0.8);
        $since = $c->prefs['retention_since'] ?? null;
        if ($strong && ! $since) {
            $c->forceFill(['prefs' => array_merge($c->prefs ?? [], ['retention_since' => now()->toDateString()])])->saveQuietly();
        } elseif (! $strong && $since) {
            $p = $c->prefs;
            unset($p['retention_since']);
            $c->forceFill(['prefs' => $p])->saveQuietly();
        }
        $got = DB::table('child_medals')->where('child_id', $c->id)->pluck('medal_key')->flip();
        $new = [];
        foreach (self::catalogue() as $k => $m) {
            if (isset($got[$k]) || ! $m['enabled']) {
                continue;
            }
            $ok = match ($m['rule']) {
                'first_surah' => count($f['complete']) >= 1,
                'streak' => $f['streak'] >= (int) $m['value'],
                'perfect' => $this->perfectExists($c),
                'juz' => ! array_diff($this->quran->surahsInJuz((int) $m['value']), $f['complete']),
                'retention' => $this->retentionDays($c->refresh()) >= (int) $m['value'],
                'khatm' => count($f['complete']) >= 114,
                default => false,
            };
            if ($ok) {
                $cert = $this->issue($c, 'medal', 'وسام «'.$m['name'].'» — '.$m['desc'], ['medal' => $k], $k);
                DB::table('child_medals')->insertOrIgnore(['child_id' => $c->id, 'medal_key' => $k, 'group_id' => GroupContext::id(),
                    'awarded_at' => now(), 'certificate_id' => $cert, 'created_at' => now(), 'updated_at' => now()]);
                $new[] = 'وسام «'.$m['name'].'»';
            }
        }
        // certificates for completed surahs / juz / the whole Quran (one each, never twice)
        $have = DB::table('certificates')->where('child_id', $c->id)->whereNull('revoked_at')->pluck('achievement')->flip();
        foreach ($f['complete'] as $s) {
            $a = 'سورة '.$this->quran->name($s);
            if (! isset($have[$a]) && $this->issue($c, 'surah', $a, ['surah' => $s, 'surahs' => [$s]])) {
                $new[] = 'شهادة '.$a;
            }
        }
        for ($j = 1; $j <= 30; $j++) {
            $ss = $this->quran->surahsInJuz($j);
            // a juz «complete» = every surah that STARTS in it memorised (surahs spanning juz boundaries count once)
            if ($ss && ! array_diff($ss, $f['complete'])) {
                $a = $j === 30 ? 'جزء عمّ كاملًا' : ($j === 29 ? 'جزء تبارك كاملًا' : 'الجزء '.Ar::digits($j).' كاملًا');
                if (! isset($have[$a]) && $this->issue($c, 'juz', $a, ['juz' => $j, 'surahs' => $ss])) {
                    $new[] = 'شهادة '.$a;
                }
            }
        }
        if (count($f['complete']) >= 114 && ! isset($have['القرآن الكريم كاملًا'])) {
            $this->issue($c, 'khatm', 'القرآن الكريم كاملًا', ['surahs' => range(1, 114)]);
            $new[] = 'شهادة ختم القرآن';
        }
        if ($new) {
            $this->notify($c, $new);
        }

        return $new;
    }

    /** create one certificate (idempotent on child + kind + achievement). Returns its id (null when it existed). */
    public function issue(Child $c, string $kind, string $achievement, array $detail = [], ?string $medal = null, ?int $by = null): ?int
    {
        if (DB::table('certificates')->where('child_id', $c->id)->where('kind', $kind)->where('achievement', $achievement)->exists()) {
            return null;
        }
        $surahs = $detail['surahs'] ?? [];
        $avg = $surahs ? DB::table('recitations')->where('child_id', $c->id)->whereIn('surah_no', $surahs)->avg('final_score') : null;
        $age = $c->birth_date ? $c->birth_date->age : 99;
        $id = DB::table('certificates')->insertGetId([
            'child_id' => $c->id, 'group_id' => GroupContext::id(), 'kind' => $kind, 'medal_key' => $medal, 'achievement' => mb_substr($achievement, 0, 160),
            'detail' => json_encode($detail, JSON_UNESCAPED_UNICODE), 'avg_score' => $avg !== null ? round((float) $avg, 2) : null,
            'grade' => $avg !== null ? GradeScale::gradeFor((float) $avg) : null,
            'style' => ($age < 13 && in_array($kind, ['surah', 'medal'], true)) ? 'kids' : 'formal',
            'teacher_name' => self::teacherName($c), 'manager_name' => self::managerName(),
            'issued_at' => now(), 'issued_by' => $by, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('certificates')->where('id', $id)->update(['code' => sprintf('KH-%s-%05d', now()->format('Y'), $id)]);
        activity('certificates')->causedBy($by ? \App\Models\User::find($by) : null)->performedOn($c)->withProperties(['certificate' => $id, 'kind' => $kind, 'what' => $achievement])->log('certificate issued');

        return $id;
    }

    public static function teacherName(Child $c): ?string
    {
        $t = DB::table('child_group')->join('halaqat', 'halaqat.id', '=', 'child_group.halaqa_id')->join('users', 'users.id', '=', 'halaqat.teacher_id')
            ->where('child_group.child_id', $c->id)->when(GroupContext::id(), fn ($q, $g) => $q->where('child_group.group_id', $g))->value('users.name');

        return $t ?: DB::table('guardians')->join('users', 'users.id', '=', 'guardians.user_id')->where('child_id', $c->id)
            ->orderByDesc('family_teacher')->orderByDesc('is_primary')->value('users.name');
    }

    public static function managerName(): ?string
    {
        $g = GroupContext::group();
        if (! $g) {
            return null;
        }
        $admin = DB::table('model_has_roles')->join('roles', 'roles.id', '=', 'model_has_roles.role_id')->join('users', 'users.id', '=', 'model_has_roles.model_id')
            ->where('model_has_roles.team_id', $g->id)->where('roles.name', 'admin')->orderBy('users.id')->value('users.name');

        return $admin ?: $g->name;
    }

    private function notify(Child $c, array $what): void
    {
        $first = explode(' ', $c->name)[0];
        $msg = '🏅 مبروك! '.$first.' أخد '.implode(' و', array_slice($what, 0, 3)).(count($what) > 3 ? ' وحاجات تانية' : '');
        $url = route('app.medals', $c);
        $to = DB::table('guardians')->where('child_id', $c->id)->pluck('user_id')
            ->merge(DB::table('child_group')->join('halaqat', 'halaqat.id', '=', 'child_group.halaqa_id')->where('child_group.child_id', $c->id)->pluck('halaqat.teacher_id'))
            ->filter()->unique();
        foreach (\App\Models\User::withoutGlobalScopes()->whereIn('id', $to)->get() as $u) {
            $u->notify(new SimpleNotice($msg, $url));
        }
    }
}
