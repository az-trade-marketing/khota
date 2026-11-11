<?php

namespace App\Jobs;

use App\Services\Eval\EvaluationService;
use App\Support\GroupContext;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RecalcUnlocked implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $timeout = 1200;

    public int $tries = 1;

    public function handle(EvaluationService $svc): void
    {
        GroupContext::eachGroup(fn () => app(EvaluationService::class)->recalcUnlocked());
    }
}
