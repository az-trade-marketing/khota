<?php

namespace App\Console\Commands;

use App\Services\GroupTransfer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * UPDATE-02: export one group (all its people, children, memorisation records, recordings, deeds, goals, plans…).
 * `--protected` = every protected group (nightly; storage/backups/groups, keep 14). Prints counts only.
 */
class GroupExport extends Command
{
    protected $signature = 'khota:export-group {group?} {--out=} {--protected} {--keep=14}';

    protected $description = 'Export a group to a tar.gz archive (ids remapped on import)';

    public function handle(GroupTransfer $tx): int
    {
        $groups = $this->option('protected')
            ? DB::table('users')->where('protected', true)->whereNotNull('onboard_group')->distinct()->pluck('onboard_group')->all()
            : array_filter([(string) $this->argument('group')]);
        if (! $groups) {
            $this->info('nothing to export');

            return self::SUCCESS;
        }
        $dir = storage_path('backups/groups');
        @mkdir($dir, 0700, true);
        foreach ($groups as $i => $g) {
            $slug = 'g'.substr(md5($g), 0, 8);
            $out = $this->option('out') && count($groups) === 1 ? $this->option('out') : $dir.'/'.$slug.'-'.now()->format('Ymd-His').'.tar.gz';
            $r = $tx->export($g, $out);
            $this->info("exported {$slug} → {$out} · ".collect($r['counts'])->filter()->map(fn ($n, $t) => "$t $n")->implode(', ')." · files {$r['files']}");
            if ($this->option('protected')) {
                $all = glob($dir.'/'.$slug.'-*.tar.gz');
                rsort($all);
                foreach (array_slice($all, (int) $this->option('keep')) as $old) {
                    unlink($old);
                }
            }
        }

        return self::SUCCESS;
    }
}
