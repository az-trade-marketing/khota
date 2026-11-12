<?php

use App\Models\Child;
use App\Models\Consent;
use App\Models\Group;
use App\Models\Halaqa;
use App\Models\Reciter;
use App\Models\User;
use App\Services\Settings;
use App\Support\GroupContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Redirector;
use Illuminate\Support\Facades\DB;
use Tests\Support\World;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(TestCase::class)->in('Unit');

// UPDATE-02 shared fixture (W2/W4 tests)
/** A second group (mosque) with its own manager, teacher, parent and child. */
function secondGroup(World $w): array
{
    $g = Group::create(['type' => 'mosque', 'name' => 'مسجد التقوى']);

    return GroupContext::run($g->id, function () use ($g) {
        $mk = function (string $n, string $m, string $role) {
            $u = User::create(['name' => $n, 'mobile' => $m, 'password' => 'secret123']);
            $u->assignRole($role);

            return $u;
        };
        $mgr = $mk('مسؤول المسجد', '01077700001', 'admin');
        $t = $mk('محفظ المسجد', '01077700002', 'teacher');
        $p = $mk('ولي أمر المسجد', '01077700003', 'parent');
        $h = Halaqa::create(['name' => 'حلقة العصر', 'teacher_id' => $t->id, 'schedule' => ['days' => [0, 2]]]);
        $c = Child::create(['name' => 'زياد', 'birth_date' => now()->subYears(10), 'halaqa_id' => $h->id]);
        $c->guardians()->attach($p->id, ['relation' => 'father', 'is_primary' => true, 'family_teacher' => false]);
        Consent::create(['user_id' => $p->id, 'child_id' => $c->id, 'policy_version' => (string) app(Settings::class)->get('policy_version'), 'accepted_at' => now()]);

        return compact('g', 'mgr', 't', 'p', 'h', 'c');
    });
}

// UPDATE-03 shared fixture (W1/W3 tests)
/** A temporary audio store with real (generated) mp3s for surah 112, ayat 1–4 (1.0 / 1.5 / 2.0 / 2.5 s tones). */
function w1_store(): Reciter
{
    $dir = sys_get_temp_dir().'/khota-audio-'.uniqid();
    config(['khota.audio_store' => $dir]);
    $rec = Reciter::create(['slug' => 'tst', 'name_ar' => 'قارئ تجربة', 'active' => true, 'verified_pct' => 100, 'is_default' => true, 'sort' => 1]);
    foreach ([1 => 1.0, 2 => 1.5, 3 => 2.0, 4 => 2.5] as $a => $sec) {
        foreach (['std' => [44100, '64k'], 'low' => [22050, '32k']] as $q => [$r, $br]) {
            @mkdir("$dir/tst/$q", 0777, true);
            exec(sprintf('ffmpeg -nostdin -v error -y -f lavfi -i sine=f=440:r=%d -t %.1f -ac 1 -c:a libmp3lame -b:a %s %s', $r, $sec, $br, escapeshellarg("$dir/tst/$q/112".str_pad($a, 3, '0', STR_PAD_LEFT).'.mp3')));
        }
        DB::table('ayah_audio')->insert(['reciter_id' => $rec->id, 'surah_no' => 112, 'ayah_no' => $a, 'path_std' => 'tst/std/112'.str_pad($a, 3, '0', STR_PAD_LEFT).'.mp3',
            'path_low' => 'tst/low/112'.str_pad($a, 3, '0', STR_PAD_LEFT).'.mp3', 'duration_ms' => (int) ($sec * 1000), 'sha256' => str_repeat('0', 64), 'bytes_std' => 1, 'bytes_low' => 1, 'created_at' => now(), 'updated_at' => now()]);
    }

    return $rec;
}

// shared by the route crawlers
/** Livewire swaps `redirect` while a component boots and restores it on dehydrate; a component that aborts in mount (403/404)
 * never restores it — harmless per web request, but in ONE long test process later plain routes would get Livewire's Redirector. */
function w4_fresh_redirector(): void
{
    app()->singleton('redirect', function ($app) {
        $r = new Redirector($app['url']);
        $r->setSession($app['session.store']);

        return $r;
    });
    app()->forgetInstance('redirect');
}
