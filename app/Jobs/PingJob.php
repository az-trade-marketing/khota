<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/** Health-check job: proves the queue worker processes jobs. */
class PingJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $token) {}

    public function handle(): void
    {
        Cache::put('queue:ping:'.$this->token, now()->toIso8601String(), 600);
        Log::info('PingJob processed', ['token' => $this->token]);
    }
}
