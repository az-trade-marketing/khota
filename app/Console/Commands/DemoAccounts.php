<?php

namespace App\Console\Commands;

use App\Models\Child;
use App\Models\User;
use App\Services\PinService;
use Database\Seeders\StagingDemoSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Staging only: (re)write ACCOUNTS-STAGING.txt. --rotate regenerates every demo password + child PINs (never the owner).
 * Passwords are only hashed in the DB and written to the chmod-600, gitignored accounts file — never to git or logs.
 */
class DemoAccounts extends Command
{
    protected $signature = 'khota:demo-accounts {--rotate}';

    protected $description = 'Rotate staging demo account passwords and child PINs';

    public function handle(): int
    {
        if (config('app.instance') === 'live' || app()->environment('production')) {
            $this->error('refused on production');

            return self::FAILURE;
        }
        if (! $this->option('rotate')) {
            $this->info('use --rotate');

            return self::SUCCESS;
        }
        $mobiles = array_merge(['01099990001', '01099990002'], array_column(StagingDemoSeeder::TEACHERS, 1), array_column(StagingDemoSeeder::PARENTS, 1));
        $lines = ['# Khota staging demo accounts — temporary passwords (rotated '.now()->toDateTimeString().'). NEVER commit / share.'];
        foreach (User::whereIn('mobile', $mobiles)->with('roles')->orderBy('id')->get() as $u) {
            if ($u->hasRole('owner')) {
                continue;
            }
            $pw = Str::password(12, symbols: false);
            $u->forceFill(['password' => $pw, 'must_change_password' => false, 'failed_logins' => 0, 'locked_until' => null, 'remember_token' => Str::random(60)])->save();
            $role = $u->getRoleNames()->intersect(['admin', 'supervisor', 'teacher', 'parent'])->first() ?? 'parent';
            $lines[] = "role: {$role} | login: {$u->mobile} | password: {$pw} | name: {$u->name}";
        }
        foreach (Child::whereNotNull('child_pin_hash')->orderBy('id')->get() as $c) {
            $pin = PinService::generate();
            $c->forceFill(['child_pin_hash' => Hash::make($pin)])->save();
            $lines[] = "role: child | login: {$c->code} | password: {$pin} | name: {$c->name}";
        }
        $f = base_path('ACCOUNTS-STAGING.txt');
        file_put_contents($f, implode("\n", $lines)."\n");
        chmod($f, 0600);
        activity('auth')->log('staging demo passwords rotated');
        $this->info('rotated '.(count($lines) - 1).' credentials → ACCOUNTS-STAGING.txt (chmod 600)');

        return self::SUCCESS;
    }
}
