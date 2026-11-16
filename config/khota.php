<?php

return [
    // UPDATE-01 W10 — fixed, not editable/hideable from admin (copied verbatim from docs/inbox/UPDATE-01.md)
    'otp_fake' => (bool) env('KHOTA_OTP_FAKE', false), // UPDATE-08 W2: tests / no channel yet — codes are not sent
    'legal_version' => '2026-11-16', // UPDATE-08 W8 privacy / terms version (date); users accept it on sign-up
    'dedication' => 'صدقة جارية على روح المغفور له بإذن الله / عادل أحمد عبدالوهاب، نسألكم الدعاء له بالرحمة والمغفرة', // UPDATE-08 W0 (Nasser)
    // ONE audio store shared by staging + production (docs/AUDIO.md §9)
    'audio_store' => env('AUDIO_STORE', '/home/khota.app/shared/audio'),
    'audio_src' => env('AUDIO_SRC', '/home/khota.app/shared/audio-src'),
    'ffmpeg' => env('FFMPEG', '/usr/bin/ffmpeg'),
    'ffprobe' => env('FFPROBE', '/usr/bin/ffprobe'),
];
