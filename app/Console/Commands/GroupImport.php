<?php

namespace App\Console\Commands;

use App\Services\GroupTransfer;
use Illuminate\Console\Command;

/** UPDATE-02: import a group archive. DRY-RUN by default (rolls back, reports); `--commit` writes. */
class GroupImport extends Command
{
    protected $signature = 'khota:import-group {file} {--commit}';

    protected $description = 'Import a group archive (dry-run unless --commit)';

    public function handle(GroupTransfer $tx): int
    {
        $r = $tx->import((string) $this->argument('file'), ! $this->option('commit'));
        $this->info(($r['dry_run'] ? 'DRY-RUN (nothing written)' : 'IMPORTED').' · '.collect($r['counts'])->filter()->map(fn ($n, $t) => "$t $n")->implode(', ')." · files {$r['files']}");
        foreach ($r['warnings'] as $w) {
            $this->warn($w);
        }

        return self::SUCCESS;
    }
}
