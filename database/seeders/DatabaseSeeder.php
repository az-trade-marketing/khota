<?php

namespace Database\Seeders;

class DatabaseSeeder extends GuardedSeeder
{
    /** Production-safe: permissions + reference data only. Demo data = StagingDemoSeeder (staging only). */
    public function run(): void
    {
        $this->call([PermissionSeeder::class, ReferenceDataSeeder::class]);
    }
}
