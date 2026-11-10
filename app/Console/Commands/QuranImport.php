<?php

namespace App\Console\Commands;

use App\Services\Quran\QuranImporter;
use Illuminate\Console\Command;

class QuranImport extends Command
{
    protected $signature = 'quran:import {--text=} {--meta=} {--force}';

    protected $description = 'Import the Tanzil Uthmani text + metadata (idempotent, verified)';

    public function handle(QuranImporter $importer): int
    {
        $text = $this->option('text');
        $meta = $this->option('meta');
        foreach ([$text ?? QuranImporter::defaultTextPath(), $meta ?? QuranImporter::defaultMetaPath()] as $p) {
            if (! is_file($p)) {
                $this->error("Missing source file: $p — see docs/QURAN-DATA.md (BLOCKED).");

                return self::FAILURE;
            }
        }
        $failures = $importer->import($text, $meta, (bool) $this->option('force'));
        foreach ($importer->report as $r) {
            $this->info($r);
        }
        if ($failures) {
            foreach ($failures as $f) {
                $this->error($f);
            }

            return self::FAILURE;
        }
        $this->info('Integrity OK: 6236 ayat / 114 surahs / 604 pages / 30 juz / 240 quarters, sha256 + words verified.');

        return self::SUCCESS;
    }
}
