<?php

namespace App\Livewire\Admin;

use App\Services\Usage as U;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** UPDATE-02 W3 «استهلاك السيرفر» (platform owner): disk, audio library, recordings / active users per group, requests per day. */
#[Layout('layouts.admin', ['title' => 'استهلاك السيرفر'])]
class Usage extends Component
{
    public function mount(): void
    {
        abort_unless(auth()->user()->isOwner(), 403);
    }

    public int $cacheCap = 2048;

    public function saveCap(): void
    {
        abort_unless(auth()->user()->isOwner(), 403);
        $this->cacheCap = max(256, min(51200, (int) $this->cacheCap));
        app(\App\Services\Settings::class)->set('audio_cache_cap_mb', $this->cacheCap);
        activity('settings')->causedBy(auth()->user())->withProperties(['audio_cache_cap_mb' => $this->cacheCap])->log('audio cache cap changed');
        $n = \App\Services\Audio\RangeTrack::enforceCap();
        $this->dispatch('toast', msg: 'اتحفظ ✓'.($n ? ' — اتشال '.\App\Support\Ar::num($n).' مقطع قديم' : ''));
    }

    public function render()
    {
        $this->cacheCap = (int) app(\App\Services\Settings::class)->get('audio_cache_cap_mb', 2048);
        $sizes = \App\Services\Audio\AudioSizes::class;

        return view('livewire.admin.usage', [
            // UPDATE-09 W5: audio download sizes + the server audio cache
            'sizes' => app($sizes)->all(), 'reciters' => \Illuminate\Support\Facades\DB::table('reciters')->orderBy('sort')->get(['slug', 'name_ar']),
            'cache' => \App\Services\Audio\RangeTrack::stats(), 'cacheHits' => \App\Services\Audio\RangeTrack::counters(),
            'cacheLast' => app(\App\Services\Settings::class)->get('audio_cache_last'), 'upstream' => app(\App\Services\Settings::class)->get('audio_upstream_check'),
            'disk' => U::disk(), 'audio' => U::dirBytes((string) config('khota.audio_store')), 'recs' => U::dirBytes(storage_path('app/private/recordings')) + U::dirBytes(storage_path('app/recordings')),
            'groups' => U::groups(), 'requests' => U::requestsPerDay(), 'alert' => U::ALERT_PCT, 'public' => U::publicMushaf(), 'reminders' => U::reminders(),
        ]);
    }
}
