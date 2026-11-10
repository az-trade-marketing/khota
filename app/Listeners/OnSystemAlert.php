<?php

namespace App\Listeners;

use App\Events\SystemAlert;
use App\Models\User;
use App\Notifications\SimpleNotice;
use Illuminate\Support\Facades\Notification;

/** Backup / Quran-integrity alerts → in-app notification to owner + admins. */
class OnSystemAlert
{
    public function handle(SystemAlert $e): void
    {
        Notification::send(User::role(['owner', 'admin'])->get(), new SimpleNotice($e->message, route('admin.dashboard')));
    }
}
