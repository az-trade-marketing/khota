<?php

use App\Services\Audio\RangeTrack;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

// Scheduler heartbeat (Phase-0 acceptance + dashboard health).
Schedule::call(function () {
    Cache::forever('scheduler:last_run', now()->toIso8601String());
    Log::channel('daily')->info('scheduler heartbeat');
})->name('scheduler-heartbeat')->everyFifteenMinutes()->withoutOverlapping();

Schedule::command('quran:verify')->dailyAt('04:10')->name('quran-verify')->withoutOverlapping();
Schedule::command('khota:strength-snapshot')->dailyAt('02:50')->name('strength-snapshot')->withoutOverlapping();
Schedule::command('khota:plans')->dailyAt('03:00')->timezone('Africa/Cairo')->name('daily-plans')->withoutOverlapping();
Schedule::command('khota:purge-recordings')->dailyAt('04:30')->name('purge-recordings');
Schedule::command('khota:evaluate')->monthlyOn(1, '02:00')->name('monthly-evaluations');
Schedule::command('khota:weekly-reports')->everyMinute()->name('weekly-reports')->withoutOverlapping();
Schedule::command('quran:audio-verify')->dailyAt('04:40')->name('audio-verify')->withoutOverlapping();
Schedule::command('khota:export-group --protected')->dailyAt('03:40')->name('protected-group-backup')->withoutOverlapping(); // UPDATE-02: extra nightly copy of protected groups
Schedule::call(fn () => RangeTrack::nightly())->dailyAt('04:50')->name('audio-range-prune'); // UPDATE-03 W1 + UPDATE-09 W5 (age + size cap, LRU)
Schedule::command('khota:audio-sizes')->weeklyOn(1, '05:10')->name('audio-sizes'); // UPDATE-09 W5
Schedule::command('khota:reminders')->everyFiveMinutes()->name('reminders')->withoutOverlapping(); // UPDATE-03 W5
Schedule::call(fn () => \App\Services\Asr\VoiceTasmeeService::prune())->dailyAt('04:55')->name('voice-retention'); // UPDATE-04 W7: audio after N days
Schedule::command('khota:disk-check')->hourly()->name('disk-check')->withoutOverlapping(); // UPDATE-02 W3: 80 % disk alert

// UPDATE-07 W5: time-based medals («ثبات الحفظ», streaks) + any missed certificate — every active learner, per group
Schedule::call(function () {
    \App\Support\GroupContext::eachGroup(function () {
        foreach (\App\Models\Child::where('status', 'active')->get() as $c) {
            try {
                app(\App\Services\Kid\MedalService::class)->check($c);
            } catch (\Throwable $e) {
                report($e);
            }
        }
    });
})->name('medals-nightly')->dailyAt('04:25')->withoutOverlapping();

// UPDATE-08 W8 «حذف الحساب والبيانات»: requests past their grace days are purged nightly
Schedule::call(fn () => app(\App\Services\Account\AccountDeletion::class)->runDue())->name('account-deletions')->dailyAt('03:40')->withoutOverlapping();
