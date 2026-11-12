<?php

/**
 * UPDATE-06 W1 «حمّل المصحف»: the Quran pack — downloaded ONCE on request, cached forever by the service worker
 * (cache «khota-quran-<version>», never touched by app updates), versioned. The KFGQPC files are served byte-for-byte.
 * Without the pack the Mushaf uses the light fallback (Amiri Quran 62 KB + plain-text titles) — no automatic megabytes.
 */
return [
    'version' => 'q1',
    'files' => [
        '/fonts/digitalkhatt-v2.woff2',
        '/fonts/kfgqpc/surah-header.ttf',
        '/fonts/kfgqpc/quran-symbols.woff2',
        '/quran-pack/q1/text.json',
    ],
];
