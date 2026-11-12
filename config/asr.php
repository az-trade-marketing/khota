<?php

/** UPDATE-04 W7 automatic tasmee — server ASR on OUR server only (children's voices never leave it). */
return [
    'enabled' => env('ASR_ENABLED', true),
    'bin' => env('ASR_BIN', '/opt/khota-asr/whisper.cpp/build/bin/whisper-cli'),
    // tarteel-ai/whisper-base-ar-quran (Apache-2.0), converted by us from the official weights → ggml, int8 (q8_0)
    'model' => env('ASR_MODEL', '/opt/khota-asr/models/ggml-model-q8_0.bin'),
    'threads' => (int) env('ASR_THREADS', 4),
    'timeout' => (int) env('ASR_TIMEOUT', 1500),           // seconds per job (≈ 0.85× real time measured for 10 min max)
    'max_seconds' => 600,                                  // max recording length (10 min)
    'max_bytes' => 25 * 1024 * 1024,
    'pause_ms' => 5000,                                    // a gap longer than this before a word = «تردد» (3 s flagged a reciter's long madd)
    'min_confidence' => 0.55,                              // below → «محتاج مراجعة» with NO score
    'retention_days' => 30,                                // group setting voice_retention_days overrides
    'daily_minutes' => 60,                                 // per group per day; group setting asr_daily_minutes overrides
    'review_days' => 7,                                    // the reviewer may correct within N days
];
