<?php

namespace App\Support;

use App\Models\Group;
use App\Models\User;
use App\Services\Settings;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * UPDATE-02 W2: the ACTIVE group of this request (= spatie permission team).
 * Web: chosen in the session (switcher), default = the user's first group; the platform owner may enter any group.
 * Console / queue / kid: none unless a caller uses run($groupId, fn).
 */
class GroupContext
{
    private static ?int $id = null;

    private static bool $set = false;

    private static array $ownerCache = [];

    /** Forget per-request caches (each web request / each test). */
    public static function reset(): void
    {
        self::$ownerCache = [];
        self::clear();
    }

    public static function id(): ?int
    {
        return self::$set ? self::$id : null;
    }

    public static function group(): ?Group
    {
        $id = self::id();

        return $id ? Group::find($id) : null;
    }

    public static function set(?int $id): void
    {
        self::$id = $id;
        self::$set = $id !== null;
        setPermissionsTeamId($id ?? 0);
        app()->forgetInstance(Settings::class);
        if (app()->bound(PermissionRegistrar::class)) {
            // roles are cached on loaded user models per team: drop them when the team changes
            $u = auth()->guard('web')->hasUser() ? auth()->guard('web')->user() : null;
            $u?->unsetRelation('roles')->unsetRelation('permissions');
        }
    }

    public static function clear(): void
    {
        self::$id = null;
        self::$set = false;
        setPermissionsTeamId(0);
    }

    /** Run $fn inside group $id (scheduler, commands, tests), restoring the previous context. */
    public static function run(?int $id, callable $fn): mixed
    {
        [$prevId, $prevSet] = [self::$id, self::$set];
        self::set($id);
        try {
            return $fn();
        } finally {
            $prevSet ? self::set($prevId) : self::clear();
        }
    }

    /** Run $fn once per active group (scheduler / batch jobs): scopes, stamping, settings and rubric follow each group. */
    public static function eachGroup(callable $fn): array
    {
        $out = [];
        foreach (DB::table('groups')->where('status', 'active')->orderBy('id')->pluck('id') as $gid) {
            $out[(int) $gid] = self::run((int) $gid, fn () => $fn((int) $gid));
        }

        return $out;
    }

    /** Groups a child belongs to. */
    public static function groupsOfChild(int $childId): array
    {
        return DB::table('child_group')->where('child_id', $childId)->pluck('group_id')->map(fn ($i) => (int) $i)->all();
    }

    public static function isOwner(?User $u): bool
    {
        if (! $u || ! $u->getKey()) {
            return false;
        }

        return self::$ownerCache[$u->getKey()] ??= DB::table('model_has_roles')->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('roles.name', 'owner')->where('model_type', User::class)->where('model_id', $u->getKey())->exists();
    }

    /** Group ids the user may enter (owner: every active group). */
    public static function groupsFor(User $u): array
    {
        if (self::isOwner($u)) {
            return DB::table('groups')->where('status', 'active')->orderBy('id')->pluck('id')->map(fn ($i) => (int) $i)->all();
        }

        return DB::table('model_has_roles')->join('groups', 'groups.id', '=', 'model_has_roles.team_id')
            ->where('model_type', User::class)->where('model_id', $u->getKey())->where('groups.status', 'active')
            ->distinct()->orderBy('groups.id')->pluck('groups.id')->map(fn ($i) => (int) $i)->all();
    }

    /** Pick the active group for a web request. */
    public static function resolveFor(User $u, ?int $wanted): ?int
    {
        $allowed = self::groupsFor($u);
        if ($wanted && in_array($wanted, $allowed, true)) {
            return $wanted;
        }
        $pref = (int) ($u->pref('group_id') ?? 0);

        return in_array($pref, $allowed, true) ? $pref : ($allowed[0] ?? null);
    }
}
