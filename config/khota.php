<?php

return [
    // UPDATE-01 W10 — fixed, not editable/hideable from admin (copied verbatim from docs/inbox/UPDATE-01.md)
    'dedication' => 'صدقة جارية على روح المرحوم / عادل أحمد عبد الوهاب، نسألكم الدعاء له بالرحمة والمغفرة',
    // ONE audio store shared by staging + production (docs/AUDIO.md §9)
    'audio_store' => env('AUDIO_STORE', '/home/khota.app/shared/audio'),
    'audio_src' => env('AUDIO_SRC', '/home/khota.app/shared/audio-src'),
    'ffmpeg' => env('FFMPEG', '/usr/bin/ffmpeg'),
    'ffprobe' => env('FFPROBE', '/usr/bin/ffprobe'),
];
