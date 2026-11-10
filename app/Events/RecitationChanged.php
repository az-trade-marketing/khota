<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

/** A recitation was recorded or its score adjusted → plans / unlocked evaluations / badges refresh. */
class RecitationChanged
{
    use Dispatchable;

    public function __construct(public int $recitationId) {}
}
