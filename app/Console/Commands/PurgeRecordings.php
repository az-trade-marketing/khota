<?php

namespace App\Console\Commands;

use App\Models\HomeRecording;
use App\Services\Settings;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Delete reviewed home recordings older than audio_retention_days (CLAUDE.md §10). Row kept, file removed. */
class PurgeRecordings extends Command
{
    protected $signature = 'khota:purge-recordings';

    protected $description = 'Delete reviewed home recording files after the retention period';

    public function handle(Settings $s): int
    {
        $days = (int) $s->get('audio_retention_days', 90);
        $n = 0;
        HomeRecording::where('status', 'reviewed')->where('reviewed_at', '<', now()->subDays($days))->where('file_path', '!=', '')
            // UPDATE-02: never purge a protected group's recordings (kept until Nasser decides move/delete)
            ->whereNotIn('child_id', DB::table('children')->where('protected', true)->select('id'))->chunkById(100, function ($rows) use (&$n) {
                foreach ($rows as $r) {
                    Storage::disk('local')->delete($r->file_path);
                    $r->forceFill(['file_path' => ''])->save();
                    $n++;
                }
            });
        $this->info("purged: $n");

        return self::SUCCESS;
    }
}
