<?php

namespace App\Console\Commands;

use App\Services\Eval\EvaluationService;
use Illuminate\Console\Command;

class Evaluate extends Command
{
    protected $signature = 'khota:evaluate {period? : YYYY-MM (default: previous month)}';

    protected $description = 'Calculate monthly evaluations (unlocked only) + percentiles';

    public function handle(EvaluationService $svc): int
    {
        $p = $this->argument('period') ?: now()->subMonthNoOverflow()->format('Y-m');
        $this->info("evaluated $p: ".$svc->calculateAll($p));

        return self::SUCCESS;
    }
}
