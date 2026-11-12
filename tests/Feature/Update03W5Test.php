<?php

use App\Notifications\Reminder;
use App\Services\Reminders\ReminderService;
use App\Services\Settings;
use App\Support\GroupContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use NotificationChannels\WebPush\WebPushChannel;
use Tests\Support\World;

test('quiet hours (across midnight), the due window and the daily cap', function () {
    expect(ReminderService::inQuiet('23:10', ['22:00', '07:00']))->toBeTrue()->and(ReminderService::inQuiet('06:59', ['22:00', '07:00']))->toBeTrue()
        ->and(ReminderService::inQuiet('07:00', ['22:00', '07:00']))->toBeFalse()->and(ReminderService::inQuiet('14:00', ['13:00', '15:00']))->toBeTrue();
    World::quran(true);
    $w = World::make();
    $svc = app(ReminderService::class);
    $w->parentA->setPref('reminders', ['on' => true, 'times' => ['17:00'], 'quiet' => ['22:00', '07:00'], 'max' => 1]);
    $at = fn ($hm) => Carbon::parse('2026-11-12 '.$hm, ReminderService::TZ);
    expect($svc->isDue($w->parentA, $at('17:02')))->toBeTrue()->and($svc->isDue($w->parentA, $at('17:06')))->toBeFalse()->and($svc->isDue($w->parentA, $at('16:59')))->toBeFalse();
    $w->parentA->setPref('reminders', ['on' => true, 'times' => ['23:00'], 'quiet' => ['22:00', '07:00'], 'max' => 3]);
    expect($svc->isDue($w->parentA->fresh(), $at('23:01')))->toBeFalse(); // quiet hours win
});

test('scheduler: ONE bundle of what is still undone; nothing if done; once per slot; max per day; tap is tracked', function () {
    World::quran(true);
    $w = World::make();
    Carbon::setTestNow(Carbon::parse('2026-11-12 17:01', ReminderService::TZ));
    $w->parentA->setPref('reminders', ['on' => true, 'times' => ['17:00', '17:00'], 'quiet' => ['22:00', '07:00'], 'max' => 3]);
    $svc = app(ReminderService::class);
    $b = $svc->bundle($w->parentA->fresh(), now());
    expect($b)->not->toBeNull()->and($b['types'])->toContain('memorise')->and($b['body'])->toContain('حفظ جديد')->and($b['url'])->toBe(route('app.plan', $w->childA));
    expect($svc->sendDue())->toBe(1)->and($svc->sendDue())->toBe(0); // once per slot
    $n = $w->parentA->fresh()->notifications()->first();
    expect($n->data['kind'])->toBe('reminder');
    $id = DB::table('reminder_log')->value('id');
    $this->actingAs($w->parentA)->get(route('reminder.open', $id))->assertRedirect(route('app.plan', $w->childA));
    expect(DB::table('reminder_log')->whereNotNull('clicked_at')->count())->toBe(1);
    // all done today (UPDATE-05 W1: done = MARKED by the user) → no reminder at the next slot
    $plan = app(App\Services\Plan\PlanService::class)->today($w->childA);
    foreach (App\Services\Plan\PlanMarks::items($plan) as $k => $its) {
        App\Services\Plan\PlanMarks::mark($w->childA, $k, $its, $w->parentA);
    }
    foreach (['new', 'near_review', 'far_review'] as $k) {
        DB::table('recitations')->insert(['child_id' => $w->childA->id, 'recorded_by' => $w->parentA->id, 'role_context' => 'parent', 'kind' => $k, 'surah_no' => 114, 'ayah_from' => 1, 'ayah_to' => 6,
            'word_from' => 1, 'word_to' => 1, 'segment_ids' => '[]', 'auto_score' => 10, 'final_score' => 10, 'grade' => 'ممتاز', 'source' => 'home', 'recorded_at' => now(), 'offline_uuid' => (string) Str::uuid(), 'created_at' => now(), 'updated_at' => now()]);
    }
    $w->parentA->setPref('reminders', ['on' => true, 'times' => ['17:00'], 'quiet' => ['22:00', '07:00'], 'max' => 3, 'types' => ['deeds' => false, 'messages' => false, 'goal' => false, 'listening' => false]]);
    expect($svc->bundle($w->parentA->fresh(), now()))->toBeNull();
    Carbon::setTestNow();
});

test('push: subscription saved after the explanation; push channel only when subscribed; groups set the default time', function () {
    World::quran();
    $w = World::make();
    $this->actingAs($w->parentA)->get(route('reminders'))->assertOk()->assertSee('فعّل التذكير على الجهاز ده')->assertSee('صوت التنبيهات');
    $this->actingAs($w->parentA)->postJson(route('push.subscribe'), ['endpoint' => 'https://fcm.googleapis.com/fcm/send/abc', 'keys' => ['p256dh' => 'BPx', 'auth' => 'au']])->assertNoContent();
    expect($w->parentA->fresh()->pushSubscriptions()->count())->toBe(1)->and($w->parentA->fresh()->pref('reminders')['on'])->toBeTrue();
    expect((new Reminder('t', 'b', '/'))->via($w->parentA->fresh()))->toContain(WebPushChannel::class)
        ->and((new Reminder('t', 'b', '/'))->via($w->parentB))->toBe(['database']);
    GroupContext::set($w->group->id);
    app(Settings::class)->set('reminder_time_default', '06:30');
    expect(app(ReminderService::class)->prefs($w->parentB)['times'])->toBe(['06:30']);
});

test('owner usage shows reminders; the command runs', function () {
    World::quran();
    $w = World::make();
    $this->actingAs($w->owner)->get(route('admin.usage'))->assertOk()->assertSee('التذكير — آخر ٧ أيام');
    Artisan::call('khota:reminders', ['--now' => true]);
    expect(Artisan::output())->toContain('reminders sent');
});
