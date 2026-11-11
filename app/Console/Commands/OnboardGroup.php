<?php

namespace App\Console\Commands;

use App\Models\Child;
use App\Models\Group;
use App\Models\Halaqa;
use App\Models\User;
use App\Support\Credential;
use App\Support\Phone;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * UPDATE-02 W1: create/update the members of a real group from the installer's secrets file
 * (GROUP_NAME=…, GROUP_TYPE=…, TEMP_PASSWORD=…, MEMBER=<name>|<mobile>). Idempotent:
 *  - new member → user (role parent = «ولي أمر محفظ»), temp password, forced change, expiry 14 days, protected.
 *  - existing member who never logged in → temp password + expiry re-issued (same file password).
 *  - existing member who already changed the password → password untouched (name/group/flags only).
 * Prints counts only — never names, mobiles or passwords.
 *
 * Test helpers (never touch protected rows):
 *  --clones=N --group=NAME  throw-away clones (mobiles 0109998xxxx) in a NON-protected group; credentials → --out (0600)
 *  --purge=NAME             delete users + children of a NON-protected onboard group
 */
class OnboardGroup extends Command
{
    protected $signature = 'khota:onboard-group {--file=} {--clones=0} {--group=} {--out=} {--purge=}';

    protected $description = 'Onboard the members of a group (real: from the secrets file; test: throw-away clones)';

    public const TEMP_DAYS = 14;

    public function handle(): int
    {
        if ($g = $this->option('purge')) {
            return $this->purge($g);
        }
        if ((int) $this->option('clones') > 0) {
            return $this->clones((int) $this->option('clones'), (string) $this->option('group'), (string) $this->option('out'));
        }
        $file = (string) $this->option('file');
        if (! is_readable($file)) {
            $this->error('file not readable');

            return self::FAILURE;
        }
        $cfg = ['members' => []];
        foreach (file($file, FILE_IGNORE_NEW_LINES) as $l) {
            if (! str_contains($l, '=') || str_starts_with(trim($l), '#')) {
                continue;
            }
            [$k, $v] = array_map('trim', explode('=', $l, 2));
            if ($k === 'MEMBER') {
                [$name, $mobile] = array_map('trim', explode('|', $v, 2) + [1 => '']);
                $cfg['members'][] = [$name, $mobile];
            } else {
                $cfg[$k] = $v;
            }
        }
        $group = $cfg['GROUP_NAME'] ?? '';
        $pw = Credential::normalize($cfg['TEMP_PASSWORD'] ?? '');
        if ($group === '' || strlen($pw) < 8 || ! $cfg['members']) {
            $this->error('file incomplete (GROUP_NAME / TEMP_PASSWORD ≥ 8 / MEMBER lines)');

            return self::FAILURE;
        }
        $type = in_array($cfg['GROUP_TYPE'] ?? '', ['family', 'mosque', 'dar'], true) ? $cfg['GROUP_TYPE'] : 'family';
        $stats = $this->upsertMembers($cfg['members'], $group, $pw, true, $type);
        $this->info("group ok · members {$stats['total']} · created {$stats['created']} · temp password (re)issued {$stats['issued']} · already active {$stats['active']}");

        return self::SUCCESS;
    }

    /** @param array<int,array{0:string,1:string}> $members */
    public function upsertMembers(array $members, string $group, string $pw, bool $protected, string $type = 'family'): array
    {
        $stats = ['total' => 0, 'created' => 0, 'issued' => 0, 'active' => 0];
        DB::transaction(function () use ($members, $group, $pw, $protected, $type, &$stats) {
            // UPDATE-02 W2: the group (= permission team); the platform owner is its manager
            $g = Group::where('name', $group)->first() ?? Group::create(['name' => $group, 'type' => $type, 'protected' => $protected, 'status' => 'active']);
            foreach (DB::table('model_has_roles')->join('roles', 'roles.id', '=', 'model_has_roles.role_id')->where('roles.name', 'owner')->pluck('model_id') as $ownerId) {
                DB::table('model_has_roles')->insertOrIgnore(['team_id' => $g->id, 'role_id' => Role::findByName('admin', 'web')->id,
                    'model_type' => User::class, 'model_id' => $ownerId]);
            }
            foreach ($members as [$name, $mobileRaw]) {
                $mobile = Phone::normalize($mobileRaw);
                if (! $mobile || $name === '') {
                    throw new \InvalidArgumentException('invalid member line #'.($stats['total'] + 1));
                }
                $u = User::withoutGlobalScopes()->where('mobile', $mobile)->first();
                if ($u && $u->onboard_group !== null && $u->onboard_group !== $group) {
                    throw new \RuntimeException('member #'.($stats['total'] + 1).' belongs to another onboard group');
                }
                if ($u && ! $u->onboard_group && DB::table('model_has_roles')->where('model_type', User::class)->where('model_id', $u->id)->exists()) {
                    throw new \RuntimeException('member #'.($stats['total'] + 1).' is an existing non-group account — refusing to take it over');
                }
                $stats['total']++;
                $fresh = ! $u;
                $u ??= new User(['mobile' => $mobile]);
                $u->forceFill(['name' => $name, 'onboard_group' => $group, 'protected' => $protected, 'is_active' => true]);
                $prefs = $u->prefs ?? [];
                $prefs['subgroup'] = 'مجموعة '.$name;
                $prefs['role_label'] = 'ولي أمر محفظ';
                $u->prefs = $prefs;
                $neverUsed = $fresh || ($u->must_change_password && ! $u->last_login_at);
                if ($neverUsed) {
                    $u->forceFill(['password' => $pw, 'must_change_password' => true, 'temp_password_expires_at' => now()->addDays(self::TEMP_DAYS),
                        'failed_logins' => 0, 'locked_until' => null]);
                    $stats['issued']++;
                } else {
                    $stats['active']++;
                }
                $u->save();
                DB::table('model_has_roles')->insertOrIgnore(['team_id' => $g->id, 'role_id' => Role::findByName('parent', 'web')->id,
                    'model_type' => User::class, 'model_id' => $u->id]);
                // their own sub-group «مجموعة <name>» (they are its responsible person)
                $h = Halaqa::withoutGlobalScopes()->where('group_id', $g->id)->where('teacher_id', $u->id)->first()
                    ?? Halaqa::withoutGlobalScopes()->create(['group_id' => $g->id, 'name' => 'مجموعة '.$name, 'teacher_id' => $u->id,
                        'gender' => 'mixed', 'active' => true, 'schedule' => ['days' => []]]);
                DB::table('halaqa_responsibles')->insertOrIgnore(['halaqa_id' => $h->id, 'user_id' => $u->id, 'kind' => 'guardian', 'created_at' => now(), 'updated_at' => now()]);
                app(PermissionRegistrar::class)->forgetCachedPermissions();
                $stats['created'] += $fresh ? 1 : 0;
                activity('onboard')->performedOn($u)->withProperties(['group' => $group, 'created' => $fresh, 'temp_issued' => $neverUsed])->log('group member onboarded');
            }
        });

        return $stats;
    }

    private function clones(int $n, string $group, string $out): int
    {
        if ($group === '' || $out === '' || ! str_starts_with($group, 'TEST-')) {
            $this->error('--group=TEST-… and --out are required for clones');

            return self::FAILURE;
        }
        $pw = 'test'.Str::lower(Str::random(6)).random_int(10, 99);
        $members = [];
        for ($i = 1; $i <= $n; $i++) {
            $members[] = ['عضو تجربة '.$i, '0109998'.str_pad((string) $i, 4, '0', STR_PAD_LEFT)];
        }
        // clones are always reset to «never used» so the e2e can replay the first login
        User::withoutGlobalScopes()->whereIn('mobile', array_column($members, 1))->where('protected', false)
            ->update(['must_change_password' => true, 'last_login_at' => null]);
        $stats = $this->upsertMembers($members, $group, $pw, false);
        $old = umask(0077);
        file_put_contents($out, json_encode(['group' => $group, 'password' => $pw, 'members' => array_column($members, 1)]));
        umask($old);
        chmod($out, 0600);
        $this->info("test clones ok · {$stats['total']} · credentials → {$out} (0600)");

        return self::SUCCESS;
    }

    private function purge(string $group): int
    {
        $g = Group::where('name', $group)->first();
        $users = User::withoutGlobalScopes()->where('onboard_group', $group)->get();
        $children = Child::withoutGlobalScopes()->withTrashed()->where(fn ($q) => $q->where('onboard_group', $group)
            ->when($g, fn ($w) => $w->orWhereIn('id', DB::table('child_group')->where('group_id', $g->id)->select('child_id'))))->get();
        if ($g?->protected || $users->contains('protected', true) || $children->contains('protected', true)) {
            $this->error('refused: group is protected');

            return self::FAILURE;
        }
        DB::transaction(function () use ($users, $children, $g) {
            foreach ($children as $c) {
                DB::table('guardians')->where('child_id', $c->id)->delete();
                $c->forceDelete();
            }
            foreach ($users as $u) {
                DB::table('guardians')->where('user_id', $u->id)->delete();
                DB::table('model_has_roles')->where('model_type', User::class)->where('model_id', $u->id)->delete();
                $u->delete();
            }
            if ($g) {
                DB::table('model_has_roles')->where('team_id', $g->id)->delete();
                Halaqa::withoutGlobalScopes()->withTrashed()->where('group_id', $g->id)->forceDelete();
                $g->delete();
            }
        });
        $this->info("purged test group · users {$users->count()} · children {$children->count()}");

        return self::SUCCESS;
    }
}
