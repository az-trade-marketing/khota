<?php

namespace App\Console\Commands;

use App\Services\Eval\EvaluationService;
use App\Support\GroupContext;
use Illuminate\Console\Command;

class Evaluate extends Command
{
    protected $signature = 'khota:evaluate {period? : YYYY-MM (default: previous month)}';

    protected $description = 'Calculate monthly evaluations (unlocked only) + percentiles';

    public function handle(EvaluationService $svc): int
    {
        $p = $this->argument('period') ?: now()->subMonthNoOverflow()->format('Y-m');
        // UPDATE-02 W2: per group (its rubric, its children, its percentiles)
        $n = GroupContext::eachGroup(fn () => app(EvaluationService::class)->calculateAll($p));
        $this->info("evaluated $p: ".array_sum($n).' in '.count($n).' groups');

        return self::SUCCESS;
    }
}
