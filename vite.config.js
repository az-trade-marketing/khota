import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

// PERFORMANCE-BUDGET §2: Chrome 80 floor.
export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/tasmee.js', 'resources/js/voice.js'],
            refresh: false,
        }),
    ],
    build: {
        target: 'chrome80',
        cssTarget: 'chrome80',
        modulePreload: { polyfill: false },
        reportCompressedSize: true,
    },
    esbuild: { target: 'chrome80' },
});
