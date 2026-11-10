<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

/** System-level alert for admins (backup failure, Quran integrity, ...). Listener creates notifications. */
class SystemAlert
{
    use Dispatchable;

    public function __construct(public string $kind, public string $message) {}
}
