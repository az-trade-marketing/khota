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
            colors: {
                ink: '#13261F', deep: '#123B2E', green: '#1E6B47', mint: '#E3F0E8', gold: '#E3A53A',
                'gold-ink': '#8A5A0B', ornament: '#B7862B', red: '#B4310A', sand: '#DDD9CE',
                paper: '#F7F5EF', page: '#FFFDF6', muted: '#55645D', line: '#E4E1D8', 'garden-bg': '#EAF3E6',
                // derived tints used verbatim by the prototype
                'gold-soft': '#FBF0DA', 'red-soft': '#FBE5DC', 'err-soft': '#FBEDE7', track: '#EDEAE2',
                'pill-line': '#C9C4B6', 'head-sub': '#CFE3D8', 'text-2': '#3D4A44', 'banner-gold': '#F2D9A0',
            },
            fontFamily: {
                sans: ['"IBM Plex Sans Arabic"', 'system-ui', 'sans-serif'],
                quran: ['"Amiri Quran"', 'serif'],
            },
            fontWeight: { medium: '400', bold: '600' },
            borderRadius: { tile: '10px', card: '14px', btn: '12px' },
        },
    },
    plugins: [],
};
