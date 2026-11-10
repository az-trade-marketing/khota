// Chrome 80 floor: Tailwind 3.4 preflight emits `[hidden]:where(:not([hidden="until-found"]))`;
// Chrome < 88 drops the whole rule (no :where) so [hidden] would not hide. Rewrite to plain `[hidden]`.
const chrome80Fixes = () => ({
    postcssPlugin: 'khota-chrome80-fixes',
    Rule(rule) {
        if (rule.selector.includes(':where(')) {
            rule.selector = rule.selector.replace(/\[hidden\]:where\(:not\(\[hidden="until-found"\]\)\)/g, '[hidden]');
        }
    },
});
chrome80Fixes.postcss = true;

export default { plugins: [require_tailwind(), chrome80Fixes(), require_autoprefixer()] };

import tailwindcss from 'tailwindcss';
import autoprefixer from 'autoprefixer';
function require_tailwind() { return tailwindcss(); }
function require_autoprefixer() { return autoprefixer(); }
