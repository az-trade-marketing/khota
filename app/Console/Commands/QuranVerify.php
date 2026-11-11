<?php

namespace App\Console\Commands;

use App\Events\SystemAlert;
use App\Services\Quran\QuranImporter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/** Nightly integrity re-check; on mismatch → admin alert (cache flag read by the dashboard + notification). */
class QuranVerify extends Command
{
    protected $signature = 'quran:verify';

    protected $description = 'Re-run the Quran integrity checks';

    public function handle(QuranImporter $importer): int
    {
        $f = $importer->verify();
        if ($f) {
            Cache::forever('quran:integrity_failed', ['at' => now()->toIso8601String(), 'failures' => $f]);
            Log::critical('Quran integrity check FAILED', $f);
            event(new SystemAlert('quran_integrity', 'فحص سلامة نص المصحف فشل: '.implode(' · ', $f)));
            foreach ($f as $x) {
                $this->error($x);
            }

            return self::FAILURE;
        }
        Cache::forget('quran:integrity_failed');
        $this->info('Quran integrity OK');

        return self::SUCCESS;
    }
}
