<?php

return [
    // ONE audio store shared by staging + production (docs/AUDIO.md §9)
    'audio_store' => env('AUDIO_STORE', '/home/khota.app/shared/audio'),
    'audio_src' => env('AUDIO_SRC', '/home/khota.app/shared/audio-src'),
    'ffmpeg' => env('FFMPEG', '/usr/bin/ffmpeg'),
    'ffprobe' => env('FFPROBE', '/usr/bin/ffprobe'),
];
