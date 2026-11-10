<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Production-safe: permissions + reference data only. Demo data = StagingDemoSeeder (staging only). */
    public function run(): void
    {
        $this->call([PermissionSeeder::class, ReferenceDataSeeder::class]);
    }
}
