<?php

namespace Database\Seeders;

use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Runs on EVERY deploy (CLAUDE.md §3): creates roles/permissions and syncs owner+admin with ALL permissions.
 * Teacher/parent scope is relation-based (App\Policies\ChildPolicy), not permission-based.
 */
class PermissionSeeder extends GuardedSeeder
{
    public const PERMISSIONS = [
        'dashboard.view' => ['supervisor'],
        'settings.manage' => [],
        'rubric.manage' => [],
        'users.manage' => [],
        'halaqat.manage' => [],
        'halaqat.view_all' => ['supervisor'],
        'children.manage' => [],
        'children.view_all' => ['supervisor'],
        'children.data_export' => [],
        'guardians.manage' => [],
        'invites.issue' => [],
        'attendance.view_all' => ['supervisor'],
        'evaluations.view_all' => ['supervisor'],
        'evaluations.manage' => ['supervisor'],
        'reports.view' => ['supervisor'],
        'scores.adjust_unlimited' => ['supervisor'],
        'scores.adjust_any' => ['supervisor'],
        'recordings.review_all' => ['supervisor'],
        'audit.view' => [],
        'fees.manage' => [],
        'audio.manage' => [],
        'certificates.manage' => [],
    ];

    public const ROLES = ['owner', 'admin', 'supervisor', 'teacher', 'parent'];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        // UPDATE-02 W2: roles are GLOBAL (team_id null) and assigned per group (team) — never create a team-bound role
        $team = getPermissionsTeamId();
        setPermissionsTeamId(null);
        foreach (self::ROLES as $r) {
            Role::findOrCreate($r, 'web');
        }
        foreach (self::PERMISSIONS as $p => $roles) {
            Permission::findOrCreate($p, 'web');
        }
        $all = Permission::all();
        Role::findByName('owner', 'web')->syncPermissions($all);
        Role::findByName('admin', 'web')->syncPermissions($all);
        foreach (['supervisor', 'teacher', 'parent'] as $r) {
            $perms = array_keys(array_filter(self::PERMISSIONS, fn ($roles) => in_array($r, $roles, true)));
            Role::findByName($r, 'web')->syncPermissions($perms);
        }
        setPermissionsTeamId($team);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
