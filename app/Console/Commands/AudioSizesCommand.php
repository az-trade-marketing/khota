<?php

namespace App\Console\Commands;

use App\Services\Audio\AudioSizes;
use Illuminate\Console\Command;

/** UPDATE-09 W5: measure the served audio files (exact bytes) → audio_sizes; --upstream: HEAD-check lower-bitrate source folders. */
class AudioSizesCommand extends Command
{
    protected $signature = 'khota:audio-sizes {--upstream : check (HEAD, throttled) whether lower-bitrate EveryAyah folders exist}';

    protected $description = 'Measure audio download sizes per reciter × quality × quran/juz/surah';

    /** source folder candidates per reciter we import at 128 kbps */
    public const UPSTREAM = [
        'minshawy-murattal' => ['Minshawy_Murattal_128kbps', 'Minshawy_Murattal_64kbps', 'Minshawy_Murattal_32kbps', 'Menshawi_32kbps', 'Menshawi_16kbps'],
        'abdulbasit-mujawwad' => ['Abdul_Basit_Mujawwad_128kbps', 'Abdul_Basit_Mujawwad_64kbps', 'Abdul_Basit_Mujawwad_32kbps', 'AbdulSamad_64kbps_QuranExplorer.Com'],
    ];

    public function handle(AudioSizes $sizes): int
    {
        $r = $sizes->measure(fn ($slug) => $this->line("measured $slug"));
        $this->info("files {$r['files']} · corrected {$r['fixed']} · missing {$r['missing']}");
        if ($this->option('upstream')) {
            $found = [];
            foreach (self::UPSTREAM as $slug => $folders) {
                foreach ($folders as $f) {
                    $url = "https://everyayah.com/data/$f/001001.mp3";
                    $h = @get_headers($url, true, stream_context_create(['http' => ['method' => 'HEAD', 'timeout' => 15, 'header' => "User-Agent: khota-audio-check\r\n"]]));
                    $ok = $h && str_contains((string) ($h[0] ?? ''), '200');
                    $len = $ok ? (is_array($h['Content-Length'] ?? null) ? end($h['Content-Length']) : ($h['Content-Length'] ?? null)) : null;
                    $found[$slug][$f] = $ok ? ['exists' => true, 'bytes_001001' => $len !== null ? (int) $len : null] : ['exists' => false];
                    $this->line(sprintf('%-22s %-40s %s', $slug, $f, $ok ? "yes ($len B for 1:1)" : 'no'));
                    sleep(1); // throttled
                }
            }
            app(\App\Services\Settings::class)->set('audio_upstream_check', ['at' => now()->toIso8601String(), 'folders' => $found]);
        }

        return self::SUCCESS;
    }
}
