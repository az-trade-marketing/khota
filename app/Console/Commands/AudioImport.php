<?php

namespace App\Console\Commands;

use App\Services\Audio\AudioImporter;
use Illuminate\Console\Command;

class AudioImport extends Command
{
    protected $signature = 'quran:audio-import {slug} {dir} {--timings=} {--name=} {--style=} {--source=} {--license=} {--allow-partial} {--includes-basmala} {--parallel=3}';

    protected $description = 'Import a per-ayah recitation pack (transcode, validate, timings)';

    public function handle(AudioImporter $imp): int
    {
        try {
            $r = $imp->import($this->argument('slug'), $this->argument('dir'), [
                'timings' => $this->option('timings'), 'name' => $this->option('name'), 'style' => $this->option('style'),
                'source' => $this->option('source'), 'license' => $this->option('license'), 'allow_partial' => $this->option('allow-partial'),
                'includes_basmala' => $this->option('includes-basmala'), 'parallel' => (int) $this->option('parallel'),
            ], fn ($d, $t) => $this->line("transcoded $d / $t"));
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $this->info("{$r->slug}: {$r->ayat_available} ayat, timings ".json_encode($r->import_report));
        $this->call('quran:audio-verify', ['reciter' => $r->slug, '--repair' => true]);   // UPDATE-01 W3: verify after every import

        return self::SUCCESS;
    }
}
