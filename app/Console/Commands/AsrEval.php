<?php

namespace App\Console\Commands;

use App\Services\Asr\Aligner;
use App\Services\Asr\VoiceTasmeeService;
use App\Services\Asr\WhisperRunner;
use App\Services\Audio\AudioStore;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

/**
 * UPDATE-04 W7 quality gate: 10 clean reciter clips (our verified per-ayah library, same EveryAyah-class sources) + 5 clips
 * with DELIBERATE omissions / substitutions cut with the word timings → the REAL pipeline (whisper.cpp + alignment) →
 * precision / recall of detected «نسيان» events (±1 word), false alarms on clean audio, real-time factor.
 */
class AsrEval extends Command
{
    protected $signature = 'khota:asr-eval {--out=docs/evidence/update-04/w7-asr-eval.json}';

    protected $description = 'Measure the automatic tasmee on a fixed test set (precision/recall, RTF)';

    private const CLEAN = [['afasy', 67, 1, 3], ['husary', 78, 1, 5], ['afasy', 112, 1, 4], ['husary', 113, 1, 5], ['afasy', 114, 1, 6],
        ['husary', 36, 1, 5], ['afasy', 55, 1, 6], ['husary', 19, 16, 18], ['afasy', 1, 1, 7], ['husary', 103, 1, 3]];

    // [reciter, surah, from, to, ayah to damage, kind, word(s)]: omit words k..l  |  sub = replace word k with word m of the same ayah
    private const CUT = [['afasy', 67, 1, 2, 2, 'omit', [3, 4]], ['husary', 112, 1, 4, 3, 'omit', [1, 2]], ['afasy', 114, 1, 6, 4, 'omit', [3, 4]],
        ['husary', 78, 1, 3, 2, 'sub', [2, 1]], ['afasy', 113, 1, 5, 2, 'sub', [3, 2]]];

    public function handle(WhisperRunner $asr): int
    {
        $tmp = sys_get_temp_dir().'/khota-asr-eval';
        @mkdir($tmp, 0770, true);
        $rows = [];
        $tp = $fp = $fn = 0;
        $cleanFalse = 0;
        $rtf = [];
        foreach (array_merge(array_map(fn ($c) => $c + [4 => null, 5 => null, 6 => null], self::CLEAN), self::CUT) as $k => [$rec, $s, $a, $b, $dmgAyah, $kind, $arg]) {
            $wav = "$tmp/c$k.wav";
            $parts = [];
            $truth = [];
            $exp = VoiceTasmeeService::expected([['s' => $s, 'from' => $a, 'to' => $b, 'kind' => 'test']]);
            $rid = DB::table('reciters')->where('slug', $rec)->value('id');
            for ($x = $a; $x <= $b; $x++) {
                $src = AudioStore::path(DB::table('ayah_audio')->where(['reciter_id' => $rid, 'surah_no' => $s, 'ayah_no' => $x])->value('path_std'));
                $out = "$tmp/c{$k}_$x.wav";
                $this->ff(['-i', $src, '-ar', '16000', '-ac', '1', $out]);
                if ($x === $dmgAyah) {
                    $tim = json_decode((string) DB::table('ayah_audio_words')->where(['reciter_id' => $rid, 'surah_no' => $s, 'ayah_no' => $x])->value('timings'), true);
                    $at = fn ($w) => collect($tim)->firstWhere(0, $w);
                    $base = collect($exp)->search(fn ($e) => $e['a'] === $x && $e['w'] === 1);
                    if ($kind === 'omit') {
                        [$w1, $w2] = $arg;
                        $cut0 = $at($w1)[1] / 1000;
                        $cut1 = $at($w2)[2] / 1000;
                        $this->ff(['-i', $out, '-filter_complex', "[0]atrim=0:$cut0,asetpts=N/SR/TB[a];[0]atrim=start=$cut1,asetpts=N/SR/TB[b];[a][b]concat=n=2:v=0:a=1", "$out.d.wav"]);
                        $truth[] = $base + $w1 - 1;
                    } else {
                        [$w, $m] = $arg; // the audio of word $w replaced by word $m
                        [$s0, $s1] = [$at($w)[1] / 1000, $at($w)[2] / 1000];
                        [$m0, $m1] = [$at($m)[1] / 1000, $at($m)[2] / 1000];
                        $this->ff(['-i', $out, '-filter_complex', "[0]atrim=0:$s0,asetpts=N/SR/TB[a];[0]atrim=$m0:$m1,asetpts=N/SR/TB[m];[0]atrim=start=$s1,asetpts=N/SR/TB[b];[a][m][b]concat=n=3:v=0:a=1", "$out.d.wav"]);
                        $truth[] = $base + $w - 1;
                    }
                    rename("$out.d.wav", $out);
                }
                $parts[] = $out;
            }
            $inputs = [];
            foreach ($parts as $p) {
                array_push($inputs, '-i', $p);
            }
            $this->ff(array_merge($inputs, ['-filter_complex', implode('', array_map(fn ($i) => "[$i]", array_keys($parts))).'concat=n='.count($parts).':v=0:a=1', $wav]));
            $res = $asr->transcribe($wav);
            $al = Aligner::align($exp, $res['words'], (int) config('asr.pause_ms', 3000));
            $events = array_values(array_filter(Aligner::events($al['words'], $al['hesitations']), fn ($e) => $e['type'] === 'forget'));
            $found = array_column($events, 'i');
            $hit = 0;
            foreach ($truth as $t) {
                if (collect($found)->contains(fn ($f) => abs($f - $t) <= 1)) {
                    $hit++;
                }
            }
            $falseHere = count(array_filter($found, fn ($f) => ! collect($truth)->contains(fn ($t) => abs($f - $t) <= 1)));
            $tp += $hit;
            $fn += count($truth) - $hit;
            $fp += $falseHere;
            if (! $truth) {
                $cleanFalse += $falseHere;
            }
            $r = $res['duration_ms'] ? round($res['seconds'] / ($res['duration_ms'] / 1000), 2) : null;
            $rtf[] = $r;
            $rows[] = ['clip' => "$rec $s:$a-$b".($kind ? " ($kind ayah $dmgAyah)" : ''), 'expected_words' => $al['expected'], 'matched' => $al['matched'],
                'unsure' => count(array_filter($al['words'], fn ($w) => $w['v'] === 'unsure')), 'confidence' => $al['confidence'],
                'truth' => $truth, 'found' => $found, 'tp' => $hit, 'fp' => $falseHere, 'secs_audio' => round($res['duration_ms'] / 1000, 1), 'rtf' => $r];
            $this->line(sprintf('%-34s conf %.2f  truth [%s]  found [%s]  rtf %s', end($rows)['clip'], $al['confidence'], implode(',', $truth), implode(',', $found), $r));
            array_map('unlink', glob("$tmp/c{$k}*") ?: []);
        }
        $summary = ['precision' => $tp + $fp ? round($tp / ($tp + $fp), 3) : null, 'recall' => $tp + $fn ? round($tp / ($tp + $fn), 3) : null,
            'tp' => $tp, 'fp' => $fp, 'fn' => $fn, 'false_alarms_on_clean_clips' => $cleanFalse, 'avg_rtf' => round(array_sum($rtf) / max(1, count($rtf)), 2),
            'model' => basename((string) config('asr.model')), 'threads' => config('asr.threads'), 'at' => now()->toDateTimeString()];
        $this->info(json_encode($summary, JSON_UNESCAPED_UNICODE));
        file_put_contents(base_path($this->option('out')), json_encode(['summary' => $summary, 'clips' => $rows], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        return self::SUCCESS;
    }

    private function ff(array $args): void
    {
        $p = new Process(array_merge(['ffmpeg', '-nostdin', '-v', 'error', '-y'], $args));
        $p->setTimeout(120)->mustRun();
    }
}
