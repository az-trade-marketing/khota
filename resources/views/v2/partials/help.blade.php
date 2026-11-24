{{-- UPDATE-09 W4 «؟»: a short sheet — 2–3 lines + a tiny looping illustration of the one gesture (CSS/SVG only, no video, no network) --}}
<div x-data="{ open: false, k: 'today', all: @js(config('v2.help')) }" x-on:khota-v2-help.window="k = $event.detail || 'today'; open = true" x-on:keydown.escape.window="open = false">
    <div x-show="open" x-cloak class="fixed inset-0 z-[60] bg-ink bg-opacity-40" x-on:click="open = false"></div>
    <div x-show="open" x-cloak role="dialog" aria-modal="true" :aria-label="all[k][0]" data-help-sheet
         class="fixed bottom-0 inset-x-0 z-[61] bg-surface rounded-t-[28px] max-w-[640px] mx-auto px-5 pt-3 pb-6">
        <div class="w-12 h-1.5 bg-line rounded-full mx-auto mb-3"></div>
        <div class="flex items-center space-x-4 space-x-reverse">
            <div class="w-[92px] h-[92px] rounded-[22px] bg-paper flex-shrink-0 flex items-center justify-center overflow-hidden" aria-hidden="true">
                <svg x-show="all[k][2] === 'tap'" viewBox="0 0 92 92" width="92" height="92"><rect x="14" y="34" width="64" height="26" rx="10" class="v2h-btn"/><circle cx="54" cy="47" r="7" class="v2h-finger"/></svg>
                <svg x-show="all[k][2] === 'word'" viewBox="0 0 92 92" width="92" height="92"><rect x="10" y="30" width="22" height="12" rx="4" fill="currentColor" opacity=".25"/><rect x="36" y="30" width="22" height="12" rx="4" class="v2h-word"/><rect x="62" y="30" width="20" height="12" rx="4" fill="currentColor" opacity=".25"/><rect x="10" y="50" width="72" height="12" rx="4" fill="currentColor" opacity=".15"/><circle cx="47" cy="40" r="7" class="v2h-finger"/></svg>
                <svg x-show="all[k][2] === 'listen'" viewBox="0 0 92 92" width="92" height="92"><path d="M30 38h10l12-10v36L40 54H30z" fill="currentColor" opacity=".7"/><path d="M60 36a14 14 0 0 1 0 20" class="v2h-wave" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round"/><path d="M66 30a22 22 0 0 1 0 32" class="v2h-wave v2h-d2" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round"/></svg>
                <svg x-show="all[k][2] === 'plusminus'" viewBox="0 0 92 92" width="92" height="92"><rect x="8" y="32" width="26" height="28" rx="8" fill="none" stroke="currentColor" stroke-width="3"/><path d="M15 46h12" stroke="currentColor" stroke-width="3"/><text x="46" y="53" text-anchor="middle" font-size="18" font-weight="700" fill="currentColor" class="v2h-num">١٢</text><rect x="58" y="32" width="26" height="28" rx="8" fill="currentColor"/><path d="M65 46h12M71 40v12" stroke="#fff" stroke-width="3"/><circle cx="71" cy="50" r="7" class="v2h-finger"/></svg>
            </div>
            <div class="flex-1 min-w-0">
                <div class="text-[20px] font-bold" x-text="all[k][0]"></div>
                <template x-for="l in all[k][1]"><p class="text-[15px] leading-7 text-text-2" x-text="l"></p></template>
            </div>
        </div>
        <button type="button" class="mt-4 w-full h-14 rounded-[18px] bg-deep text-on-deep text-[18px] font-bold" x-on:click="open = false">فهمت</button>
    </div>
</div>
<style>
.v2h-btn{fill:rgb(var(--c-gold))}.v2h-finger{fill:rgb(var(--c-deep));opacity:.55;animation:v2tap 1.6s ease-in-out infinite;transform-origin:center}
.v2h-word{fill:currentColor;opacity:.25;animation:v2word 1.6s steps(1) infinite}.v2h-wave{animation:v2wave 1.4s ease-in-out infinite}.v2h-d2{animation-delay:.3s}
@keyframes v2tap{0%,100%{transform:translate(8px,12px);opacity:0}30%{opacity:.6}50%{transform:translate(0,0);opacity:.7}60%{transform:scale(.8)}}
@keyframes v2word{0%,45%{fill:currentColor;opacity:.25}50%,100%{fill:rgb(var(--c-red));opacity:.55}}
@keyframes v2wave{0%,100%{opacity:.2}50%{opacity:1}}
@media (prefers-reduced-motion: reduce){.v2h-finger,.v2h-word,.v2h-wave{animation:none}}
</style>
