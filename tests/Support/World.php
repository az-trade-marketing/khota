<?php

namespace Tests\Support;

use App\Models\Child;
use App\Models\Consent;
use App\Models\Group;
use App\Models\Halaqa;
use App\Models\User;
use App\Services\Quran\QuranImporter;
use App\Support\GroupContext;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Support\Facades\Cache;

/** Minimal fixture world for feature tests (no Quran import). */
class World
{
    public User $owner;

    public User $admin;

    public User $supervisor;

    public User $teacherA;

    public User $teacherB;

    public User $parentA;

    public User $parentB;

    public User $familyParent;

    public Halaqa $halaqaA;

    public Halaqa $halaqaB;

    public Group $group;

    public Child $childA;      // halaqa A, parent A (family_teacher)

    public Child $childB;      // halaqa B, parent B

    public Child $familyChild; // no halaqa, familyParent teaches

    /** Import the real Quran tables into the in-memory DB (~1–2 s; words optional). */
    public static function quran(bool $words = false): void
    {
        $f = app(QuranImporter::class)->import(force: true, withWords: $words);
        if ($f) {
            throw new \RuntimeException(implode('; ', $f));
        }
        Cache::flush();
    }

    public static function make(): self
    {
        (new PermissionSeeder)->run();
        (new ReferenceDataSeeder)->run();
        $w = new self;
        // UPDATE-02 W2: everything below lives in group #1 (the Dar); the owner is platform-level (team 0)
        $w->group = Group::create(['type' => 'dar', 'name' => 'دار النور']);
        $mk = function (string $name, string $mobile, string $role) {
            $u = User::create(['name' => $name, 'mobile' => $mobile, 'password' => 'secret123']);
            $u->assignRole($role);

            return $u;
        };
        $w->owner = User::create(['name' => 'Owner', 'email' => 'owner@khota.app', 'password' => 'secret123']);
        $w->owner->assignRole('owner');
        GroupContext::set($w->group->id);
        $w->admin = $mk('Admin', '01099990001', 'admin');
        $w->supervisor = $mk('Supervisor', '01099990002', 'supervisor');
        $w->teacherA = $mk('TeacherA', '01099900001', 'teacher');
        $w->teacherB = $mk('TeacherB', '01099900002', 'teacher');
        $w->parentA = $mk('ParentA', '01099910000', 'parent');
        $w->parentB = $mk('ParentB', '01099910001', 'parent');
        $w->familyParent = $mk('FamilyParent', '01099910002', 'parent');
        $w->halaqaA = Halaqa::create(['name' => 'A', 'teacher_id' => $w->teacherA->id, 'schedule' => ['days' => [6, 1, 3], 'time' => '16:00']]);
        $w->halaqaB = Halaqa::create(['name' => 'B', 'teacher_id' => $w->teacherB->id, 'schedule' => ['days' => [0, 2, 4], 'time' => '16:00']]);
        $w->childA = Child::create(['name' => 'يوسف', 'birth_date' => now()->subYears(9), 'halaqa_id' => $w->halaqaA->id]);
        $w->childB = Child::create(['name' => 'عمر', 'birth_date' => now()->subYears(8), 'halaqa_id' => $w->halaqaB->id]);
        $w->familyChild = Child::create(['name' => 'سارة', 'birth_date' => now()->subYears(8)]);
        $link = function (User $p, Child $c, bool $family) {
            $c->guardians()->attach($p->id, ['relation' => 'father', 'is_primary' => true, 'family_teacher' => $family]);
            Consent::create(['user_id' => $p->id, 'child_id' => $c->id, 'policy_version' => '1', 'accepted_at' => now()]);
        };
        $link($w->parentA, $w->childA, true);
        $link($w->parentB, $w->childB, false);
        $link($w->familyParent, $w->familyChild, true);

        return $w;
    }
}
