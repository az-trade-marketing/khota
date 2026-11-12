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

    public function render()
    {
        return view('livewire.admin.usage', [
            'disk' => U::disk(), 'audio' => U::dirBytes((string) config('khota.audio_store')), 'recs' => U::dirBytes(storage_path('app/private/recordings')) + U::dirBytes(storage_path('app/recordings')),
            'groups' => U::groups(), 'requests' => U::requestsPerDay(), 'alert' => U::ALERT_PCT, 'public' => U::publicMushaf(), 'reminders' => U::reminders(),
        ]);
    }
}
