/** Khota tokens — docs/UI-DESIGN-CONTRACT.md (no other colours). Tailwind 3.4 (NOT v4: Chrome 80 floor). */
export default {
    content: [
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
        './app/Livewire/**/*.php',
        './app/View/**/*.php',
        './app/Support/**/*.php',
    ],
    corePlugins: {
        // Keep shipped CSS free of features unsupported on Chrome 80 (PERFORMANCE-BUDGET §2).
        backdropBlur: false, backdropBrightness: false, backdropContrast: false, backdropGrayscale: false,
        backdropHueRotate: false, backdropInvert: false, backdropOpacity: false, backdropSaturate: false,
        backdropSepia: false, backdropFilter: false, aspectRatio: false, container: false,
    },
    theme: {
        extend: {
            // UPDATE-01 W11: every token is a CSS variable (light/dark sets in resources/css/app.css)
            colors: {
                'ink': 'rgb(var(--c-ink) / <alpha-value>)',
                'deep': 'rgb(var(--c-deep) / <alpha-value>)',
                'accent': 'rgb(var(--c-accent) / <alpha-value>)',
                'on-gold': 'rgb(var(--c-on-gold) / <alpha-value>)',
                'green': 'rgb(var(--c-green) / <alpha-value>)',
                'mint': 'rgb(var(--c-mint) / <alpha-value>)',
                'gold': 'rgb(var(--c-gold) / <alpha-value>)',
                'gold-ink': 'rgb(var(--c-gold-ink) / <alpha-value>)',
                'ornament': 'rgb(var(--c-ornament) / <alpha-value>)',
                'red': 'rgb(var(--c-red) / <alpha-value>)',
                'sand': 'rgb(var(--c-sand) / <alpha-value>)',
                'paper': 'rgb(var(--c-paper) / <alpha-value>)',
                'page': 'rgb(var(--c-page) / <alpha-value>)',
                'muted': 'rgb(var(--c-muted) / <alpha-value>)',
                'line': 'rgb(var(--c-line) / <alpha-value>)',
                'garden-bg': 'rgb(var(--c-garden-bg) / <alpha-value>)',
                'gold-soft': 'rgb(var(--c-gold-soft) / <alpha-value>)',
                'red-soft': 'rgb(var(--c-red-soft) / <alpha-value>)',
                'err-soft': 'rgb(var(--c-err-soft) / <alpha-value>)',
                'track': 'rgb(var(--c-track) / <alpha-value>)',
                'pill-line': 'rgb(var(--c-pill-line) / <alpha-value>)',
                'head-sub': 'rgb(var(--c-head-sub) / <alpha-value>)',
                'text-2': 'rgb(var(--c-text-2) / <alpha-value>)',
                'banner-gold': 'rgb(var(--c-banner-gold) / <alpha-value>)',
                'surface': 'rgb(var(--c-surface) / <alpha-value>)',
                'on-deep': 'rgb(var(--c-on-deep) / <alpha-value>)',
                'quran': 'rgb(var(--c-quran) / <alpha-value>)',
                'garden-ink': 'rgb(var(--c-garden-ink) / <alpha-value>)',
            },
            fontFamily: {
                sans: ['Cairo', 'system-ui', 'sans-serif'], // UPDATE-03 W6
                quran: ['"Amiri Quran"', 'serif'], // UPDATE-03 W8: Digital Khatt only under .fx-rich (app.css)
            },
            fontWeight: { medium: '500', bold: '700' }, // Cairo ships 400/500/600/700
            borderRadius: { tile: '14px', card: '22px', btn: '16px' }, // UPDATE-03 W7 (design: cards 20–24, buttons 14–18)
        },
    },
    plugins: [],
};
