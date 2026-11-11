<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * UPDATE-02 W2 (additive): groups (أسرة / مسجد / دار) = spatie permission TEAMS, sub-groups = halaqat + group_id,
 * child ↔ group membership, per-group rows (goals, evaluations, reports, plans, rubric, deed items, settings).
 * Data move is a separate migration (…002100) so this one stays pure schema.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('groups')) {
            Schema::create('groups', function (Blueprint $t) {
                $t->id();
                $t->string('type', 10)->default('dar'); // family|mosque|dar
                $t->string('name', 120);
                $t->string('logo_path')->nullable();
                $t->string('area', 120)->nullable();
                $t->boolean('protected')->default(false);
                $t->string('status', 12)->default('active'); // active|suspended
                $t->unsignedInteger('storage_quota_mb')->default(2048);
                $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('group_settings')) {
            Schema::create('group_settings', function (Blueprint $t) {
                $t->id();
                $t->foreignId('group_id')->constrained('groups')->cascadeOnDelete();
                $t->string('key', 80);
                $t->json('value')->nullable();
                $t->timestamps();
                $t->unique(['group_id', 'key']);
            });
        }
        if (! Schema::hasColumn('halaqat', 'group_id')) {
            Schema::table('halaqat', function (Blueprint $t) {
                $t->foreignId('group_id')->nullable()->after('id')->constrained('groups')->nullOnDelete();
            });
        }
        if (! Schema::hasTable('halaqa_responsibles')) {
            Schema::create('halaqa_responsibles', function (Blueprint $t) {
                $t->id();
                $t->foreignId('halaqa_id')->constrained('halaqat')->cascadeOnDelete();
                $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $t->string('kind', 10)->default('teacher'); // teacher|guardian
                $t->timestamps();
                $t->unique(['halaqa_id', 'user_id']);
            });
        }
        if (! Schema::hasTable('child_group')) {
            Schema::create('child_group', function (Blueprint $t) {
                $t->id();
                $t->foreignId('child_id')->constrained('children')->cascadeOnDelete();
                $t->foreignId('group_id')->constrained('groups')->cascadeOnDelete();
                $t->foreignId('halaqa_id')->nullable()->constrained('halaqat')->nullOnDelete();
                $t->date('joined_at')->nullable();
                $t->timestamps();
                $t->unique(['child_id', 'group_id']);
            });
        }
        foreach (['goals', 'evaluations', 'weekly_reports', 'daily_plans', 'recitations', 'home_recordings', 'deed_logs', 'attendance', 'age_bands', 'eval_components', 'eval_levels', 'deed_items'] as $tbl) {
            if (! Schema::hasColumn($tbl, 'group_id')) {
                Schema::table($tbl, function (Blueprint $t) {
                    $t->foreignId('group_id')->nullable()->constrained('groups')->nullOnDelete();
                });
            }
        }
        if (! collect(Schema::getIndexes('groups'))->contains('name', 'groups_status_index')) {
            Schema::table('groups', fn (Blueprint $t) => $t->index('status'));
        }

        // spatie permission teams: team = group (0 = platform level, e.g. the owner).
        // A fresh install already has these columns (spatie's migration with teams=true) → only upgrade old schemas.
        if (! Schema::hasColumn('roles', 'team_id')) {
            Schema::table('roles', function (Blueprint $t) {
                $t->unsignedBigInteger('team_id')->nullable()->after('id')->index('roles_team_foreign_key_index');
            });
            if (DB::getDriverName() !== 'sqlite') {
                Schema::table('roles', function (Blueprint $t) {
                    $t->dropUnique(['name', 'guard_name']);
                    $t->unique(['team_id', 'name', 'guard_name']);
                });
            }
        }
        foreach (['model_has_roles' => 'role_id', 'model_has_permissions' => 'permission_id'] as $tbl => $pivot) {
            if (! Schema::hasColumn($tbl, 'team_id')) {
                Schema::table($tbl, function (Blueprint $t) {
                    $t->unsignedBigInteger('team_id')->default(0)->first();
                });
            }
            $pk = collect(Schema::getIndexes($tbl))->firstWhere('primary', true);
            if ($pk && ($pk['columns'][0] ?? null) !== 'team_id') {
                // the FK on role_id/permission_id rides on the old primary key → give it its own index first (MariaDB errno 150)
                if (! collect(Schema::getIndexes($tbl))->contains('name', $tbl.'_'.$pivot.'_fk_index')) {
                    Schema::table($tbl, fn (Blueprint $t) => $t->index($pivot, $tbl.'_'.$pivot.'_fk_index'));
                }
                Schema::table($tbl, function (Blueprint $t) use ($tbl, $pivot) {
                    $t->dropPrimary();
                    $t->primary(['team_id', $pivot, 'model_id', 'model_type'], $tbl.'_role_model_type_primary');
                });
            }
            if (! collect(Schema::getIndexes($tbl))->contains('name', $tbl.'_team_foreign_key_index')) {
                Schema::table($tbl, fn (Blueprint $t) => $t->index('team_id', $tbl.'_team_foreign_key_index'));
            }
        }
    }

    public function down(): void
    {
        // additive-only project: no destructive down on staging data
    }
};
