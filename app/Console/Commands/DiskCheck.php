<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Notifications\SimpleNotice;
use App\Services\Usage;
use App\Support\Ar;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/** UPDATE-02 W3: hourly; at ≥ 80 % disk the platform owner gets an in-app alert (at most once a day). Groups near their quota too. */
class DiskCheck extends Command
{
    protected $signature = 'khota:disk-check';

    protected $description = 'Alert the owner when the disk (or a group quota) passes 80 %';

    public function handle(): int
    {
        $owners = User::withoutGlobalScopes()->whereIn('id', DB::table('model_has_roles')->join('roles', 'roles.id', '=', 'model_has_roles.role_id')->where('roles.name', 'owner')->select('model_id'))->get();
        $d = Usage::disk();
        if ($d['pct'] >= Usage::ALERT_PCT && Cache::add('disk-alert:'.now()->toDateString(), 1, 86400)) {
            Notification::send($owners, new SimpleNotice('تنبيه: مساحة السيرفر وصلت '.Ar::num($d['pct']).'٪', route('admin.usage')));
            activity('usage')->withProperties($d)->log('disk alert');
        }
        foreach (Usage::groups() as $g) {
            if ($g['quota'] > 0 && $g['storage'] / $g['quota'] * 100 >= Usage::ALERT_PCT && Cache::add('quota-alert:'.$g['id'].':'.now()->toDateString(), 1, 86400)) {
                Notification::send($owners, new SimpleNotice('مجموعة «'.$g['name'].'» قرّبت تخلّص مساحة التسجيلات', route('admin.usage')));
            }
        }
        $this->info('disk '.$d['pct'].'%');

        return self::SUCCESS;
    }
}
