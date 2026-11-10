<?php

namespace App\Console\Commands;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

/**
 * Idempotent install/deploy step: permissions + reference data + owner account + Quran import.
 * Owner credentials come from /home/nasser/.secrets/khota.env (OWNER_EMAIL / OWNER_PASSWORD) — never printed.
 */
class Install extends Command
{
    protected $signature = 'khota:install {--secrets=/home/nasser/.secrets/khota.env} {--skip-quran}';

    protected $description = 'Seed permissions/reference data, ensure owner account, import Quran';

    public function handle(): int
    {
        $this->call('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true]);

        $email = env('OWNER_EMAIL');
        $password = null;
        $f = $this->option('secrets');
        if (is_readable($f)) {
            foreach (file($f, FILE_IGNORE_NEW_LINES) as $line) {
                if (preg_match('/^(OWNER_EMAIL|OWNER_PASSWORD)=(.*)$/', $line, $m)) {
                    $v = trim($m[2], "\"' ");
                    $m[1] === 'OWNER_EMAIL' ? $email = $v : $password = $v;
                }
            }
        }
        if ($email && ! User::where('email', $email)->exists()) {
            if (! $password) {
                $this->error('OWNER_PASSWORD not available — owner not created.');

                return self::FAILURE;
            }
            $u = User::create(['name' => 'مالك النظام', 'email' => mb_strtolower($email), 'password' => $password, 'must_change_password' => true]);
            $u->assignRole('owner');
            $this->info('Owner account created (forced password change on first login).');
        } elseif ($email) {
            User::where('email', $email)->first()?->assignRole('owner');
            $this->info('Owner account present.');
        }

        if (! $this->option('skip-quran')) {
            if (Artisan::call('quran:import') !== 0) {
                $this->error(trim(Artisan::output()));

                return self::FAILURE;
            }
            $this->info(trim(Artisan::output()));
        }

        return self::SUCCESS;
    }
}
