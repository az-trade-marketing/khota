<?php

namespace App\Services\Asr;

use RuntimeException;
use Symfony\Component\Process\Process;

/** UPDATE-04 W7: ffmpeg → 16 kHz mono wav → whisper.cpp (tarteel-ai/whisper-base-ar-quran, q8_0, greedy, word timestamps). */
class WhisperRunner
{
    public const PAD_MS = 800;

    /** @return array{words: array<int, array{text:string,t0:int,t1:int}>, duration_ms:int, seconds:float} */
    public function transcribe(string $audioPath): array
    {
        $tmp = sys_get_temp_dir().'/khota-asr-'.bin2hex(random_bytes(6));
        try {
            // 0.8 s of leading silence: whisper otherwise tends to drop the first words (measured: the basmala of Al-Fatiha)
            $p = new Process(['ffmpeg', '-nostdin', '-v', 'error', '-y', '-i', $audioPath, '-t', (string) config('asr.max_seconds', 600), '-af', 'adelay='.self::PAD_MS, '-ar', '16000', '-ac', '1', $tmp.'.wav']);
            $p->setTimeout(120)->run();
            if (! $p->isSuccessful() || ! is_file($tmp.'.wav')) {
                throw new RuntimeException('audio decode failed');
            }
            $dur = max(0, (int) round(((filesize($tmp.'.wav') - 44) / 32000) * 1000) - self::PAD_MS);
            $t = microtime(true);
            // nice 10: the web always wins the CPU (measured: no change in page latency while a job runs)
            $w = new Process(['nice', '-n', '10', config('asr.bin'), '-m', config('asr.model'), '-l', 'ar', '-t', (string) config('asr.threads', 4), '-bs', '1', '-bo', '1', '-nfa',
                '-ml', '1', '-sow', '-oj', '-of', $tmp, '-f', $tmp.'.wav', '-np']);
            $w->setTimeout((int) config('asr.timeout', 1500))->run();
            $secs = microtime(true) - $t;
            if (! $w->isSuccessful() || ! is_file($tmp.'.json')) {
                throw new RuntimeException('asr failed: '.mb_substr($w->getErrorOutput(), 0, 160));
            }
            $j = json_decode((string) file_get_contents($tmp.'.json'), true) ?: [];
            $words = [];
            foreach ($j['transcription'] ?? [] as $s) {
                $txt = trim((string) ($s['text'] ?? ''));
                if ($txt === '' || preg_match('/^[\[\(\*]/u', $txt)) { // «[موسيقى]» / blank markers
                    continue;
                }
                $words[] = ['text' => $txt, 't0' => max(0, (int) ($s['offsets']['from'] ?? 0) - self::PAD_MS), 't1' => max(0, (int) ($s['offsets']['to'] ?? 0) - self::PAD_MS)];
            }

            return ['words' => $words, 'duration_ms' => $dur, 'seconds' => round($secs, 2)];
        } finally {
            foreach (['.wav', '.json'] as $x) {
                @unlink($tmp.$x);
            }
        }
    }
}
