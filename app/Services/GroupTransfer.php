<?php

namespace App\Services;

use App\Models\Child;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * UPDATE-02: move one group's data between instances (staging → production) or keep a nightly copy.
 * Archive = tar.gz { data.json, files/<storage path> }. Every table is exported with its own ids; on import every id is
 * remapped (new rows, nothing overwritten), reference data travels by natural key (badge key, deed item key, error type
 * name, reciter slug, age band name, role name), users outside the group by mobile/email (else → the platform owner).
 * Import is all-or-nothing in one transaction; --dry-run rolls back and only reports.
 *
 * SPEC: table => [where (parent table . column), user-ref columns, other remaps]. Order = dependency order.
 */
class GroupTransfer
{
    public const FORMAT = 2;

    /** child-owned tables: table => [user columns, extra id maps (column => table)] */
    public const CHILD_TABLES = [
        'guardians' => [['user_id'], []],
        'consents' => [['user_id'], []],
        'segment_plans' => [['set_by_user_id'], []],
        'ayah_splits' => [['set_by_user_id'], []],
        'segments' => [[], []],
        'prior_balance_entries' => [['set_by_user_id'], []],
        'recitations' => [['recorded_by', 'adjusted_by'], []],
        'goals' => [['created_by'], []],
        'evaluations' => [['locked_by'], ['age_band_id' => 'ref:age_bands']],
        'deed_logs' => [['recorded_by', 'confirmed_by'], ['item_id' => 'ref:deed_items']],
        'child_deed_prefs' => [[], ['item_id' => 'ref:deed_items']],
        'child_badges' => [[], ['badge_id' => 'ref:badges']],
        'listening_tasks' => [['set_by'], ['reciter_id' => 'ref:reciters']],
        'listening_log' => [[], ['task_id' => 'listening_tasks']],
        'home_recordings' => [['uploaded_by'], ['reviewed_recitation_id' => 'recitations']],
        'daily_plans' => [[], []],
        'strength_snapshots' => [[], []],
        'weekly_reports' => [[], []],
        'fees' => [['collected_by'], []],
        'message_log' => [['user_id', 'by_user_id'], []],
    ];

    /** natural keys of reference tables */
    public const REFS = ['age_bands' => 'name', 'deed_items' => 'key', 'badges' => 'key', 'reciters' => 'slug', 'error_types' => 'name_ar'];

    /** Group selector → [user ids, child ids]. W1: onboard_group string; W2 adds groups.id (see groupScope()). */
    /** Per-group tables: only rows of THIS group travel (a child in several groups keeps the others' rows). */
    public const PER_GROUP = ['goals', 'evaluations', 'weekly_reports', 'daily_plans'];

    public function resolve(string $ref): ?object
    {
        return ctype_digit($ref) ? DB::table('groups')->where('id', (int) $ref)->first() : DB::table('groups')->where('name', $ref)->first();
    }

    /** Group → [member user ids (platform owners excluded), child ids]. */
    public function members(object $g): array
    {
        $owners = DB::table('model_has_roles')->join('roles', 'roles.id', '=', 'model_has_roles.role_id')->where('roles.name', 'owner')->pluck('model_id')->all();
        $users = DB::table('model_has_roles')->where('team_id', $g->id)->where('model_type', User::class)
            ->whereNotIn('model_id', $owners)->distinct()->pluck('model_id')->all();
        $children = DB::table('child_group')->where('group_id', $g->id)->pluck('child_id')->all();

        return [$users, $children];
    }

    public function export(string $ref, string $outFile): array
    {
        $g = $this->resolve($ref) ?? throw new RuntimeException('group not found');
        [$userIds, $childIds] = $this->members($g);
        $group = $g->name;
        $data = ['format' => self::FORMAT, 'app_version' => trim((string) @file_get_contents(base_path('VERSION'))), 'group' => $group,
            'exported_at' => now()->toIso8601String(), 'tables' => [], 'refs' => [], 'foreign_users' => []];
        $data['tables']['users'] = DB::table('users')->whereIn('id', $userIds)->get()->map(fn ($r) => (array) $r + ['remember_token' => null])->all();
        $data['tables']['user_roles'] = DB::table('model_has_roles')->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('model_type', User::class)->where('model_has_roles.team_id', $g->id)->whereIn('model_id', $userIds)->get(['model_id', 'roles.name'])->map(fn ($r) => (array) $r)->all();
        $data['tables']['group'] = [(array) $g];
        $data['tables']['group_settings'] = DB::table('group_settings')->where('group_id', $g->id)->get()->map(fn ($r) => (array) $r)->all();
        $data['tables']['halaqat'] = DB::table('halaqat')->where('group_id', $g->id)->get()->map(fn ($r) => (array) $r)->all();
        $data['tables']['halaqa_responsibles'] = DB::table('halaqa_responsibles')->whereIn('halaqa_id', array_column($data['tables']['halaqat'], 'id'))->get()->map(fn ($r) => (array) $r)->all();
        $data['tables']['children'] = DB::table('children')->whereIn('id', $childIds)->get()->map(fn ($r) => (array) $r)->all();
        $data['tables']['child_group'] = DB::table('child_group')->where('group_id', $g->id)->get()->map(fn ($r) => (array) $r)->all();
        foreach (self::CHILD_TABLES as $t => $_) {
            if (Schema::hasTable($t)) {
                $data['tables'][$t] = DB::table($t)->whereIn('child_id', $childIds)
                    ->when(in_array($t, self::PER_GROUP, true), fn ($q) => $q->where(fn ($w) => $w->where('group_id', $g->id)->orWhereNull('group_id')))
                    ->orderBy('id')->get()->map(fn ($r) => (array) $r)->all();
            }
        }
        $segIds = array_column($data['tables']['segments'], 'id');
        $recIds = array_column($data['tables']['recitations'], 'id');
        $data['tables']['segment_reviews'] = DB::table('segment_reviews')->whereIn('segment_id', $segIds)->orderBy('id')->get()->map(fn ($r) => (array) $r)->all();
        $data['tables']['recitation_errors'] = DB::table('recitation_errors')->whereIn('recitation_id', $recIds)->orderBy('id')->get()->map(fn ($r) => (array) $r)->all();
        $data['tables']['notifications'] = DB::table('notifications')->where('notifiable_type', User::class)->whereIn('notifiable_id', $userIds)->get()->map(fn ($r) => (array) $r)->all();
        $data['tables']['activity_log'] = DB::table('activity_log')->where(fn ($q) => $q
            ->where(fn ($w) => $w->where('subject_type', Child::class)->whereIn('subject_id', $childIds))
            ->orWhere(fn ($w) => $w->where('subject_type', User::class)->whereIn('subject_id', $userIds))
            ->orWhere(fn ($w) => $w->where('causer_type', User::class)->whereIn('causer_id', $userIds)))->orderBy('id')->get()->map(fn ($r) => (array) $r)->all();
        // reference natural keys + users referenced from outside the group
        foreach (self::REFS as $t => $k) {
            $data['refs'][$t] = DB::table($t)->pluck($k, 'id')->all();
        }
        $data['refs']['error_types'] = DB::table('error_types')->pluck('name_ar', 'id')->all();
        $outside = [];
        foreach ($data['tables'] as $t => $rows) {
            foreach ($this->userCols($t) as $col) {
                foreach ($rows as $r) {
                    if (! empty($r[$col]) && ! in_array($r[$col], $userIds)) {
                        $outside[$r[$col]] = true;
                    }
                }
            }
        }
        $data['foreign_users'] = DB::table('users')->whereIn('id', array_keys($outside))->get(['id', 'mobile', 'email', 'name'])->keyBy('id')->map(fn ($r) => (array) $r)->all();
        $data['counts'] = array_map('count', $data['tables']);
        $data['checksum'] = $this->checksum($data['tables']);

        // archive
        $files = array_values(array_filter(array_merge(array_column($data['tables']['home_recordings'], 'file_path'), array_column($data['tables']['children'], 'photo'))));
        $tmp = sys_get_temp_dir().'/khota-export-'.uniqid();
        mkdir($tmp.'/files', 0700, true);
        file_put_contents($tmp.'/data.json', json_encode($data, JSON_UNESCAPED_UNICODE));
        $nf = 0;
        foreach ($files as $f) {
            if (Storage::disk('local')->exists($f)) {
                @mkdir(dirname($tmp.'/files/'.$f), 0700, true);
                copy(Storage::disk('local')->path($f), $tmp.'/files/'.$f);
                $nf++;
            }
        }
        $old = umask(0077);
        $tarCmd = sprintf('tar -czf %s -C %s data.json files', escapeshellarg($outFile), escapeshellarg($tmp));
        exec($tarCmd, $o, $rc);
        umask($old);
        exec('rm -rf '.escapeshellarg($tmp));
        if ($rc !== 0) {
            throw new RuntimeException('tar failed');
        }
        @chmod($outFile, 0600);

        return ['counts' => $data['counts'], 'files' => $nf, 'checksum' => $data['checksum']];
    }

    /** @return array{counts:array, files:int, warnings:array, dry_run:bool} */
    public function import(string $file, bool $dryRun = true): array
    {
        $tmp = sys_get_temp_dir().'/khota-import-'.uniqid();
        mkdir($tmp, 0700, true);
        exec(sprintf('tar -xzf %s -C %s', escapeshellarg($file), escapeshellarg($tmp)), $o, $rc);
        try {
            if ($rc !== 0 || ! is_file($tmp.'/data.json')) {
                throw new RuntimeException('not a group archive');
            }
            $data = json_decode(file_get_contents($tmp.'/data.json'), true, flags: JSON_THROW_ON_ERROR);
            if (($data['format'] ?? 0) > self::FORMAT) {
                throw new RuntimeException('archive format is newer than this app');
            }
            if ($this->checksum($data['tables']) !== $data['checksum']) {
                throw new RuntimeException('archive checksum mismatch');
            }
            $warnings = [];
            $copied = [];
            $counts = [];
            DB::beginTransaction();
            try {
                $map = ['users' => []];
                // users: refuse a mobile/email that already belongs to someone else
                foreach ($data['tables']['users'] as $u) {
                    $clash = DB::table('users')->where(fn ($q) => $q->where('mobile', $u['mobile'])->when($u['email'], fn ($w) => $w->orWhere('email', $u['email'])))->first();
                    if ($clash) {
                        throw new RuntimeException('a user of this group already exists here (mobile/email) — import refused');
                    }
                    $map['users'][$u['id']] = $this->insert('users', $u, ['onboard_group' => $data['group']]);
                }
                $owner = DB::table('model_has_roles')->join('roles', 'roles.id', '=', 'model_has_roles.role_id')->where('roles.name', 'owner')->value('model_id');
                foreach ($data['foreign_users'] as $id => $fu) {
                    $found = DB::table('users')->where(fn ($q) => $q->when($fu['mobile'], fn ($w) => $w->where('mobile', $fu['mobile']))
                        ->when($fu['email'], fn ($w) => $w->orWhere('email', $fu['email'])))->value('id');
                    $map['users'][$id] = $found ?: $owner;
                    if (! $found) {
                        $warnings[] = 'outside user #'.$id.' → mapped to the owner';
                    }
                }
                // the group itself (renamed if the name is taken), its settings, members (team roles) and the owner as manager
                $src = $data['tables']['group'][0] ?? ['name' => $data['group'], 'type' => 'family'];
                $name = $src['name'];
                if (DB::table('groups')->where('name', $name)->exists()) {
                    $name .= ' (منقولة '.now()->format('Y-m-d').')';
                    $warnings[] = 'group name taken here → «'.$name.'»';
                }
                $gid = $this->insert('groups', $src, ['name' => $name, 'created_by' => null]);
                foreach ($data['tables']['group_settings'] ?? [] as $r) {
                    $this->insert('group_settings', $r, ['group_id' => $gid]);
                }
                foreach ($data['tables']['user_roles'] as $r) {
                    $role = DB::table('roles')->where('name', $r['name'])->value('id');
                    if ($role) {
                        DB::table('model_has_roles')->insertOrIgnore(['team_id' => $gid, 'role_id' => $role, 'model_type' => User::class, 'model_id' => $map['users'][$r['model_id']]]);
                    }
                }
                $adminRole = DB::table('roles')->where('name', 'admin')->value('id');
                foreach (DB::table('model_has_roles')->join('roles', 'roles.id', '=', 'model_has_roles.role_id')->where('roles.name', 'owner')->pluck('model_id') as $o) {
                    DB::table('model_has_roles')->insertOrIgnore(['team_id' => $gid, 'role_id' => $adminRole, 'model_type' => User::class, 'model_id' => $o]);
                }
                // reference natural keys → local ids
                foreach (self::REFS as $t => $k) {
                    $local = DB::table($t)->pluck('id', $k)->all();
                    $map['ref:'.$t] = [];
                    foreach ($data['refs'][$t] ?? [] as $id => $key) {
                        $map['ref:'.$t][$id] = $local[$key] ?? null;
                    }
                }
                $map['children'] = [];
                foreach ($data['tables']['children'] as $c) {
                    $code = $c['code'];
                    if (DB::table('children')->where('code', $code)->exists()) {
                        $code = Child::nextCode();
                        $warnings[] = 'child code '.$c['code'].' taken here → '.$code.' (send the child the new code)';
                    }
                    $map['children'][$c['id']] = $this->insert('children', $c, ['code' => $code, 'halaqa_id' => null, 'onboard_group' => $name]);
                }
                $map['halaqat'] = [];
                foreach ($data['tables']['halaqat'] ?? [] as $h) {
                    $map['halaqat'][$h['id']] = $this->insert('halaqat', $h, ['group_id' => $gid, 'teacher_id' => $h['teacher_id'] ? ($map['users'][$h['teacher_id']] ?? null) : null]);
                }
                foreach ($data['tables']['halaqa_responsibles'] ?? [] as $r) {
                    if (isset($map['users'][$r['user_id']], $map['halaqat'][$r['halaqa_id']])) {
                        $this->insert('halaqa_responsibles', $r, ['halaqa_id' => $map['halaqat'][$r['halaqa_id']], 'user_id' => $map['users'][$r['user_id']]]);
                    }
                }
                foreach ($data['tables']['child_group'] ?? [] as $r) {
                    $h = $r['halaqa_id'] ? ($map['halaqat'][$r['halaqa_id']] ?? null) : null;
                    $this->insert('child_group', $r, ['child_id' => $map['children'][$r['child_id']], 'group_id' => $gid, 'halaqa_id' => $h]);
                    DB::table('children')->where('id', $map['children'][$r['child_id']])->update(['halaqa_id' => $h]);
                }
                $later = []; // home_recordings.reviewed_recitation_id needs recitations first (already earlier in order)
                foreach (self::CHILD_TABLES as $t => [$userCols, $maps]) {
                    if (! Schema::hasTable($t) || empty($data['tables'][$t])) {
                        continue;
                    }
                    $map[$t] = [];
                    foreach ($data['tables'][$t] as $r) {
                        $over = ['child_id' => $map['children'][$r['child_id']]];
                        if (array_key_exists('group_id', $r)) {
                            $over['group_id'] = $gid; // this group's rows (and legacy rows without one) → the imported group
                        }
                        foreach ($userCols as $col) {
                            if (array_key_exists($col, $r) && $r[$col] !== null) {
                                $over[$col] = $map['users'][$r[$col]] ?? $owner;
                            }
                        }
                        foreach ($maps as $col => $mt) {
                            if (array_key_exists($col, $r) && $r[$col] !== null) {
                                $over[$col] = $map[$mt][$r[$col]] ?? null;
                            }
                        }
                        $map[$t][$r['id']] = $this->insert($t, $r, $over);
                    }
                }
                $map['segment_reviews'] = [];
                foreach ($data['tables']['segment_reviews'] as $r) {
                    $this->insert('segment_reviews', $r, ['segment_id' => $map['segments'][$r['segment_id']], 'recitation_id' => $r['recitation_id'] ? ($map['recitations'][$r['recitation_id']] ?? null) : null]);
                }
                $etLocal = DB::table('error_types')->pluck('id', 'name_ar')->all();
                foreach ($data['tables']['recitation_errors'] as $r) {
                    $this->insert('recitation_errors', $r, ['recitation_id' => $map['recitations'][$r['recitation_id']],
                        'error_type_id' => $etLocal[$data['refs']['error_types'][$r['error_type_id']] ?? ''] ?? $r['error_type_id']]);
                }
                // json id lists inside recitations.segment_ids
                foreach ($map['recitations'] ?? [] as $old => $new) {
                    $ids = json_decode((string) DB::table('recitations')->where('id', $new)->value('segment_ids'), true) ?: [];
                    DB::table('recitations')->where('id', $new)->update(['segment_ids' => json_encode(array_values(array_filter(array_map(fn ($i) => $map['segments'][$i] ?? null, $ids))))]);
                }
                foreach ($data['tables']['notifications'] as $r) {
                    $this->insert('notifications', $r, ['notifiable_id' => $map['users'][$r['notifiable_id']]], keepId: true);
                }
                foreach ($data['tables']['activity_log'] as $r) {
                    $sub = $r['subject_type'] === Child::class ? ($map['children'][$r['subject_id']] ?? null) : ($r['subject_type'] === User::class ? ($map['users'][$r['subject_id']] ?? null) : null);
                    $this->insert('activity_log', $r, ['subject_id' => $sub, 'causer_id' => $r['causer_id'] ? ($map['users'][$r['causer_id']] ?? null) : null]);
                }
                // files
                foreach ([['home_recordings', 'file_path'], ['children', 'photo']] as [$t, $col]) {
                    foreach ($data['tables'][$t] as $r) {
                        if (! empty($r[$col]) && is_file($tmp.'/files/'.$r[$col])) {
                            if (! $dryRun) {
                                Storage::disk('local')->put($r[$col], file_get_contents($tmp.'/files/'.$r[$col]));
                            }
                            $copied[] = $r[$col];
                        }
                    }
                }
                foreach ($data['tables'] as $t => $rows) {
                    $counts[$t] = count($rows);
                }
                $dryRun ? DB::rollBack() : DB::commit();
            } catch (\Throwable $e) {
                DB::rollBack();
                throw $e;
            }

            return ['counts' => $counts, 'files' => count($copied), 'warnings' => $warnings, 'dry_run' => $dryRun];
        } finally {
            exec('rm -rf '.escapeshellarg($tmp));
        }
    }

    /** Insert a row with a NEW id (columns intersected with this schema). */
    private function insert(string $t, array $row, array $over, bool $keepId = false): int|string
    {
        static $cols = [];
        $cols[$t] ??= array_flip(Schema::getColumnListing($t));
        $r = array_intersect_key(array_merge($row, $over), $cols[$t]);
        foreach ($r as $k => $v) {
            if (is_array($v)) {
                $r[$k] = json_encode($v, JSON_UNESCAPED_UNICODE);
            }
        }
        if ($keepId) {
            DB::table($t)->insert($r);

            return $r['id'];
        }
        unset($r['id']);

        return DB::table($t)->insertGetId($r);
    }

    private function userCols(string $t): array
    {
        return match ($t) {
            'activity_log' => ['causer_id'],
            'notifications', 'users', 'children', 'user_roles' => [],
            'segment_reviews', 'recitation_errors' => [],
            default => self::CHILD_TABLES[$t][0] ?? [],
        };
    }

    public function checksum(array $tables): string
    {
        return hash('sha256', json_encode(array_map(fn ($rows) => array_map(fn ($r) => array_values((array) $r), $rows), $tables), JSON_UNESCAPED_UNICODE));
    }
}
