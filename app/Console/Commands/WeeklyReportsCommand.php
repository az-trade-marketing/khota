<?php

namespace App\Console\Commands;

use App\Models\Child;
use App\Services\Reports\WeeklyReports;
use App\Services\Settings;
use App\Support\GroupContext;
use Illuminate\Console\Command;

class WeeklyReportsCommand extends Command
{
    protected $signature = 'khota:weekly-reports {--force}';

    protected $description = 'Build + notify weekly parent reports on the configured day/time';

    public function handle(WeeklyReports $w, Settings $s): int
    {
        $now = now();
        $n = 0;
        // UPDATE-02 W2: per group — each group has its own report day/time and its own reports
        GroupContext::eachGroup(function () use ($now, &$n) {
            $s = app(Settings::class);
            $w = app(WeeklyReports::class);
            if (! $this->option('force') && ($now->dayOfWeek !== (int) $s->get('report_day', 4) || $now->format('H:i') !== (string) $s->get('report_time', '18:00'))) {
                return;
            }
            Child::where('status', 'active')->with('guardians')->chunkById(50, function ($cs) use ($w, &$n) {
                foreach ($cs as $c) {
                    $r = $w->build($c);
                    if ($c->guardians->isNotEmpty()) {
                        $w->notify($r);
                    }
                    $n++;
                }
            });
        });
        $this->info("weekly reports: $n");

        return self::SUCCESS;
    }
}
