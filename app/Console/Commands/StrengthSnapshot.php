<?php

namespace App\Console\Commands;

use App\Models\Child;
use App\Services\Memory\ChildMemory;
use Illuminate\Console\Command;

class StrengthSnapshot extends Command
{
    protected $signature = 'khota:strength-snapshot';

    protected $description = 'Nightly per-child strength snapshot (retention trend, evaluations, garden)';

    public function handle(ChildMemory $mem): int
    {
        $n = 0;
        Child::where('status', 'active')->chunkById(100, function ($children) use ($mem, &$n) {
            foreach ($children as $c) {
                $mem->snapshot($c);
                $n++;
            }
        });
        $this->info("snapshots: $n");

        return self::SUCCESS;
    }
}
