<?php

namespace App\Console\Commands;

use App\Models\Child;
use App\Models\Goal;
use App\Services\Plan\GoalService;
use App\Services\Plan\PlanService;
use App\Support\GroupContext;
use Illuminate\Console\Command;

/** 03:00 Cairo: refresh goal forecasts (alerts) then build every active child's plan for today. */
class BuildPlans extends Command
{
    protected $signature = 'khota:plans';

    protected $description = 'Daily plans + goal forecasts';

    public function handle(PlanService $plans, GoalService $goals): int
    {
        $n = 0;
        // UPDATE-02 W2: per group (its goals → its plans)
        GroupContext::eachGroup(function () use (&$n) {
            $goals = app(GoalService::class);
            $plans = app(PlanService::class);
            Goal::where('status', 'active')->with('child.halaqa')->chunkById(100, fn ($gs) => $gs->each(fn ($g) => $goals->refresh($g)));
            Child::where('status', 'active')->with('halaqa')->chunkById(50, function ($cs) use ($plans, &$n) {
                foreach ($cs as $c) {
                    $plans->build($c, now());
                    $n++;
                }
            });
        });
        $this->info("plans: $n");

        return self::SUCCESS;
    }
}
