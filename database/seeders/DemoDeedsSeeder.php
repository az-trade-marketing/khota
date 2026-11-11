<?php

namespace Database\Seeders;

use App\Models\Child;
use App\Services\Deeds\DeedService;
use Illuminate\Support\Facades\DB;

/** Staging only: ~10 days of «طاعاتي» per demo child (some confirmed, some waiting). Skips children that already have logs. */
class DemoDeedsSeeder extends GuardedSeeder
{
    protected static bool $demoGroup = true;

    public function run(): void
    {
        if (config('app.instance') === 'live' || app()->environment('production')) {
            return;
        }
        $s = app(DeedService::class);
        foreach (Child::where('status', 'active')->get() as $c) {
            if (DB::table('deed_logs')->where('child_id', $c->id)->exists()) {
                continue;
            }
            mt_srand($c->id * 31);
            for ($d = 10; $d >= 0; $d--) {
                $day = now()->subDays($d);
                foreach ($s->items($c, $day) as $i) {
                    $r = mt_rand(1, 100);
                    if ($r > 75) {
                        continue;
                    }
                    $status = $i->kind === 'prayer' ? ($r < 55 ? 'done' : ($r < 68 ? 'late' : 'missed')) : 'done';
                    $confirmed = $d > 1 || mt_rand(0, 1);
                    DB::table('deed_logs')->insert(['child_id' => $c->id, 'item_id' => $i->id, 'day' => $day->toDateString(), 'status' => $status,
                        'recorded_by_role' => 'child', 'confirmed_at' => $confirmed ? $day->copy()->setTime(21, 0) : null, 'created_at' => now(), 'updated_at' => now()]);
                }
            }
        }
    }
}
