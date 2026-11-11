<?php

namespace App\Console\Commands;

use App\Models\Child;
use App\Models\User;
use App\Services\PinService;
use App\Support\Protection;
use Database\Seeders\StagingDemoSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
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
        $lines = ['# Format: role | name | login | password  (the password is the LAST field — copy to end of line).',
            '# Khota staging demo accounts — temporary passwords (rotated '.now()->toDateTimeString().'). NEVER commit / share.'];
        $f = base_path('ACCOUNTS-STAGING.txt');
        $tmp = $f.'.tmp';
        Protection::guard(function () use ($mobiles, &$lines, $tmp) {
            DB::transaction(function () use ($mobiles, &$lines, $tmp) {
                foreach (User::whereIn('mobile', $mobiles)->where('protected', false)->whereNull('onboard_group')->with('roles')->orderBy('id')->get() as $u) {
                    if ($u->hasRole('owner')) {
                        continue;
                    }
                    $pw = self::phoneFriendlyPassword();
                    $u->forceFill(['password' => $pw, 'must_change_password' => false, 'failed_logins' => 0, 'locked_until' => null, 'remember_token' => Str::random(60)])->save();
                    $role = $u->getRoleNames()->intersect(['admin', 'supervisor', 'teacher', 'parent'])->first() ?? 'parent';
                    $lines[] = "role: {$role} | name: {$u->name} | login: {$u->mobile} | password: {$pw}";
                }
                foreach (Child::whereNotNull('child_pin_hash')->where('protected', false)->whereNull('onboard_group')->orderBy('id')->get() as $c) {
                    $pin = PinService::generate();
                    $c->forceFill(['child_pin_hash' => Hash::make($pin)])->save();
                    $lines[] = "role: child | name: {$c->name} | login: {$c->code} | password: {$pin}";
                }
                // write the file BEFORE commit (a failed write rolls the DB back), then swap atomically
                $old = umask(0077);
                file_put_contents($tmp, implode("\n", $lines)."\n");
                umask($old);
                chmod($tmp, 0600);
            });
        });
        rename($tmp, $f);
        chmod($f, 0600);
        activity('auth')->log('staging demo passwords rotated');
        $this->info('rotated '.(count($lines) - 2).' credentials → ACCOUNTS-STAGING.txt (chmod 600)');

        return self::SUCCESS;
    }

    /**
     * HOTFIX-01: 10 chars, lowercase + digits only, no look-alikes (0 o 1 l i), ≥1 letter and ≥1 digit —
     * easy to read off a phone screen and type on any keyboard; still satisfies Password::min(8)->letters()->numbers().
     */
    public static function phoneFriendlyPassword(int $len = 10): string
    {
        $letters = 'abcdefghjkmnpqrstuvwxyz';
        $digits = '23456789';
        $all = $letters.$digits;
        do {
            $pw = '';
            for ($i = 0; $i < $len; $i++) {
                $pw .= $all[random_int(0, strlen($all) - 1)];
            }
        } while (! preg_match('/[a-z]/', $pw) || ! preg_match('/\d/', $pw));

        return $pw;
    }
}
