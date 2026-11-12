<?php

namespace App\Jobs;

use App\Models\VoiceTasmee;
use App\Services\Asr\VoiceTasmeeService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/** UPDATE-04 W7: runs on the «asr» queue (ONE worker → concurrency 1), never on the web request. */
class TranscribeVoice implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout;

    public function __construct(public int $voiceId)
    {
        $this->onConnection(config('queue.default') === 'sync' ? 'sync' : 'redis-asr')->onQueue('asr');
        $this->timeout = (int) config('asr.timeout', 1500) + 60;
    }

    public function handle(VoiceTasmeeService $svc): void
    {
        if ($v = VoiceTasmee::find($this->voiceId)) {
            $svc->process($v);
        }
    }

    public function failed(\Throwable $e): void
    {
        VoiceTasmee::whereKey($this->voiceId)->whereIn('status', ['queued', 'processing'])->update(['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 250)]);
    }
}
