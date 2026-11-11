<?php

namespace App\Console\Commands;

use App\Models\Reciter;
use App\Services\Audio\AudioVerifier;
use Illuminate\Console\Command;

class AudioVerify extends Command
{
    protected $signature = 'quran:audio-verify {reciter?} {--repair}';

    protected $description = 'Verify every ayah file of every reciter (exists, decodes, duration, sha256); --repair fixes only broken ones';

    public function handle(AudioVerifier $v): int
    {
        $q = Reciter::query()->where('ayat_available', '>', 0)->orderBy('sort');
        if ($slug = $this->argument('reciter')) {
            $q->where('slug', $slug);
        }
        $allOk = true;
        foreach ($q->get() as $r) {
            $res = $v->verify($r, fn ($n) => $this->line("  {$r->slug}: $n checked"));
            if ($res['broken'] && $this->option('repair')) {
                $this->warn("{$r->slug}: repairing ".count($res['broken']));
                $res = $v->repair($r, $res['broken']);
                foreach ($v->log as $l) {
                    $this->line('   '.$l);
                }
                $v->log = [];
            }
            $pct = round($res['ok'] / 62.36, 2);
            $this->info(sprintf('%-22s %4d / 6236 ok (%s%%) broken: %s', $r->slug, $res['ok'], $pct, $res['broken'] ? json_encode(array_slice($res['broken'], 0, 6, true), JSON_UNESCAPED_UNICODE) : '0'));
            $allOk = $allOk && ! $res['broken'];
        }

        return $allOk ? self::SUCCESS : self::FAILURE;
    }
}
