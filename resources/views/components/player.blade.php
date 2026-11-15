{{-- Shared mini player (AUDIO.md §4) — binds to the ONE module singleton $store.player (UPDATE-01 W2). Rendered only when a reciter exists. --}}
@if (\App\Services\Audio\Audio::available())
<div x-data x-cloak x-effect="document.body.style.paddingBottom = $store.player.on ? '64px' : ''">
    {{-- UPDATE-04 W1 mini player: ONE row, 56 px — reciter initial · prev · play 48 · next · repeat · speed; tap the title → full sheet --}}
    <div data-khota-dock x-show="$store.player.on" class="bg-deep text-on-deep rounded-[18px] shadow-lg h-14 px-1.5 flex items-center fixed left-2 right-2 sm:right-[120px] sm:bottom-3 z-30 max-w-[620px] mx-auto"
         style="bottom: calc(66px + env(safe-area-inset-bottom))" role="region" aria-label="المشغل">
        <button type="button" class="w-10 h-10 rounded-full bg-gold text-on-gold font-bold text-[17px] flex-shrink-0" x-on:click="$store.player.open = true" :aria-label="'القارئ: ' + $store.player.reciterName()"
            x-text="(($store.player.reciterName() || '').replace(/^[^\u0621-\u064A]+/, '').match(/[\u0621-\u064A]/) || ['خ'])[0]"></button>
        <div class="flex-1 min-w-0 mx-2 leading-4 cursor-pointer" x-on:click="$store.player.open = true">
            <div class="text-[13px] font-bold truncate" x-text="$store.player.err || $store.player.label()"></div>
            <div class="text-[11px] text-head-sub truncate"><span x-text="$store.player.reciterName()"></span><span x-show="$store.player.loading" x-text="' · بيحمّل…'"></span><span x-show="$store.player.wait > 0" x-text="' · ردّد ' + $store.player.ar($store.player.wait)"></span></div>
        </div>
        <button type="button" x-show="$store.player.failed" class="h-10 px-2 rounded-[12px] bg-gold text-on-gold text-xs font-bold" x-on:click="$store.player.retry()">حاول تاني</button>
        <button type="button" class="w-10 h-10 flex items-center justify-center" x-on:click="$store.player.prev()" aria-label="الآية اللي فاتت"><svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M18 5h-2v14h2zM15 12L5 5v14z"/></svg></button>
        <button type="button" class="w-12 h-12 rounded-full bg-gold text-on-gold flex items-center justify-center flex-shrink-0" x-on:click="$store.player.toggle()" :aria-label="$store.player.failed ? 'حاول تاني' : ($store.player.playing ? 'إيقاف مؤقت' : 'تشغيل')">
            <svg x-show="$store.player.failed" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M20 12a8 8 0 1 1-2.3-5.7M20 4v5h-5"/></svg>
            <svg x-show="!$store.player.failed && !$store.player.playing" width="22" height="22" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 4l12 8-12 8z"/></svg>
            <svg x-show="!$store.player.failed && $store.player.playing" width="22" height="22" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6 4h4v16H6zM14 4h4v16h-4z"/></svg>
        </button>
        <button type="button" class="w-10 h-10 flex items-center justify-center" x-on:click="$store.player.next()" aria-label="الآية الجاية"><svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6 5h2v14H6zM9 12l10-7v14z"/></svg></button>
        <button type="button" class="w-10 h-10 flex items-center justify-center" x-on:click="$store.player.open = !$store.player.open" aria-label="كرّر واحفظ"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M17 2l4 4-4 4M3 11V9a3 3 0 0 1 3-3h15M7 22l-4-4 4-4M21 13v2a3 3 0 0 1-3 3H3"/></svg></button>
        <button type="button" class="h-10 min-w-[40px] px-1 text-[12px] font-bold" x-on:click="$store.player.open = true" aria-label="السرعة" x-text="'×' + $store.player.ar($store.player.s.speed)"></button>
        <button type="button" class="w-8 h-10 text-[13px] opacity-80" x-on:click="$store.player.close()" aria-label="قفل المشغل">✕</button>
    </div>
    <div x-show="$store.player.open && $store.player.on" class="fixed top-0 bottom-0 left-0 right-0 z-40 bg-ink bg-opacity-30" x-on:click="$store.player.open = false"></div>
    <div x-show="$store.player.open && $store.player.on" role="dialog" aria-modal="true" aria-label="كرّر واحفظ" class="fixed bottom-0 left-0 right-0 z-50 bg-surface rounded-t-2xl p-4 max-w-[640px] mx-auto max-h-[80vh] overflow-y-auto space-y-3 text-ink">
        <div class="flex justify-between items-center"><strong>كرّر واحفظ</strong><button type="button" class="w-12 h-12 text-muted" x-on:click="$store.player.open = false" aria-label="إغلاق">✕</button></div>
        @php($pill = "m-[3px] min-h-[48px] px-3 rounded-full text-[13px] font-bold border-[1.5px]")
        {{-- UPDATE-08 W1: «٧» added (Nasser) + «رقم تاني» for any count 1–99 --}}
        <template x-for="row in [['each','كرّر كل آية',[1,2,3,5,7,10,20,0]],['range','كرّر المدى كله',[1,2,3,5,7,10,20,0]]]" :key="row[0]">
            <div x-data="{ other: false, n: '' }"><div class="text-xs text-muted mb-1" x-text="row[1]"></div>
                <div class="flex flex-wrap -m-[3px]">
                    <template x-for="v in row[2]" :key="v">
                        <button type="button" class="{{ $pill }}" :class="$store.player.s[row[0]] === v ? 'bg-deep border-deep text-on-deep' : 'bg-surface border-pill-line'" x-on:click="$store.player.set(row[0], v)"
                                x-text="row[0] === 'pause' ? (v === 0 ? 'بدون' : $store.player.ar(v) + '×') : (row[0] === 'speed' ? $store.player.ar(v) + '×' : (v === 0 ? (row[0] === 'sleep' ? 'لا' : '∞') : $store.player.ar(v)))"></button>
                    </template>
                    <template x-if="row[0] === 'each' || row[0] === 'range'">
                        <span class="inline-flex items-center">
                            <button type="button" class="{{ $pill }}" :class="!row[2].includes($store.player.s[row[0]]) ? 'bg-deep border-deep text-on-deep' : 'bg-surface border-pill-line'" x-show="!other" x-on:click="other = true"
                                    x-text="!row[2].includes($store.player.s[row[0]]) ? $store.player.ar($store.player.s[row[0]]) : 'رقم تاني'"></button>
                            <span x-show="other" x-cloak class="inline-flex items-center m-[3px]"><input type="number" min="1" max="99" inputmode="numeric" x-model="n" class="w-20 min-h-[44px] rounded-btn border border-pill-line px-2 text-center" :aria-label="row[1] + ' — رقم تاني'">
                                <button type="button" class="{{ $pill }} bg-deep border-deep text-on-deep" x-on:click="const v = Math.max(1, Math.min(99, parseInt(window.khotaWestern ? window.khotaWestern(n) : n, 10) || 0)); if (v) $store.player.set(row[0], v); other = false">تمام</button></span>
                        </span>
                    </template>
                </div>
            </div>
        </template>
        {{-- UPDATE-04 W3: pause after each repetition, in SECONDS (+ custom 1–120) or «قد طول الآية» ×1 / ×2 — remembered per user + child --}}
        <div x-data="{ other: false, n: '' }">
            <div class="text-xs text-muted mb-1">وقفة بعد كل تكرار عشان تردّد</div>
            <div class="flex flex-wrap items-center -m-[3px]">
                <template x-for="v in [0, 5, 10, 20, 30]" :key="'ps' + v">
                    <button type="button" class="{{ $pill }}" :class="$store.player.pauseKey() === v ? 'bg-deep border-deep text-on-deep' : 'bg-surface border-pill-line'" x-on:click="other = false; $store.player.setPause(v)"
                            x-text="v === 0 ? 'بدون' : $store.player.ar(v) + ' ث'"></button>
                </template>
                <button type="button" class="{{ $pill }}" :class="(other || ([0, 5, 10, 20, 30].indexOf($store.player.pauseKey()) === -1 && typeof $store.player.pauseKey() === 'number')) ? 'bg-deep border-deep text-on-deep' : 'bg-surface border-pill-line'"
                        x-on:click="other = !other; $nextTick(() => $refs.pn && $refs.pn.focus())"
                        x-text="(typeof $store.player.pauseKey() === 'number' && [0, 5, 10, 20, 30].indexOf($store.player.pauseKey()) === -1) ? $store.player.ar($store.player.pauseKey()) + ' ث' : 'رقم تاني'"></button>
                <template x-for="f in ['x1', 'x2']" :key="f">
                    <button type="button" class="{{ $pill }}" :class="$store.player.pauseKey() === f ? 'bg-deep border-deep text-on-deep' : 'bg-surface border-pill-line'" x-on:click="other = false; $store.player.setPause(f)"
                            x-text="'قد طول الآية ' + (f === 'x1' ? '×١' : '×٢')"></button>
                </template>
            </div>
            <form x-show="other" x-cloak class="flex items-center mt-2" x-on:submit.prevent="const s = parseInt(window.khotaWestern ? window.khotaWestern(n) : n, 10); if (s >= 1 && s <= 120) { $store.player.setPause(s); other = false }">
                <input x-ref="pn" x-model="n" inputmode="numeric" maxlength="3" placeholder="من ١ لـ ١٢٠ ثانية" aria-label="الوقفة بالثواني (١–١٢٠)" class="w-40 min-h-[48px] rounded-btn border border-pill-line px-3">
                <button class="mr-2 min-h-[48px] px-4 rounded-btn bg-deep text-on-deep font-bold">تمام</button>
            </form>
        </div>
        <template x-for="row in [['speed','السرعة',[0.75,1,1.25]],['sleep','إيقاف بعد (دقيقة)',[0,10,20,30]]]" :key="row[0]">
            <div><div class="text-xs text-muted mb-1" x-text="row[1]"></div>
                <div class="flex flex-wrap -m-[3px]">
                    <template x-for="v in row[2]" :key="v">
                        <button type="button" class="{{ $pill }}" :class="$store.player.s[row[0]] === v ? 'bg-deep border-deep text-on-deep' : 'bg-surface border-pill-line'" x-on:click="$store.player.set(row[0], v)"
                                x-text="row[0] === 'pause' ? (v === 0 ? 'بدون' : $store.player.ar(v) + '×') : (row[0] === 'speed' ? $store.player.ar(v) + '×' : (v === 0 ? (row[0] === 'sleep' ? 'لا' : '∞') : $store.player.ar(v)))"></button>
                    </template>
                </div>
            </div>
        </template>
        <div class="flex flex-wrap -m-[3px]">
            <button type="button" class="{{ $pill }}" :class="$store.player.s.cumulative ? 'bg-deep border-deep text-on-deep' : 'bg-surface border-pill-line'" x-on:click="$store.player.set('cumulative', !$store.player.s.cumulative)">تراكمي</button>
            <button type="button" class="{{ $pill }}" :class="$store.player.s.hide ? 'bg-deep border-deep text-on-deep' : 'bg-surface border-pill-line'" x-on:click="$store.player.set('hide', !$store.player.s.hide)">اختبر نفسك</button>
        </div>
        <div x-show="$store.player.m && $store.player.m.reciters.length > 1">
            <div class="text-xs text-muted mb-1">القارئ</div>
            <div class="flex flex-wrap -m-[3px]">
                <template x-for="r in ($store.player.m ? $store.player.m.reciters : [])" :key="r[0]">
                    <button type="button" class="{{ $pill }}" :disabled="!r[3]" :class="($store.player.reciterSlug === r[0] ? 'bg-deep border-deep text-on-deep' : 'bg-surface border-pill-line') + (r[3] ? '' : ' opacity-50')" x-on:click="$store.player.reciter(r[0])"
                            x-text="r[1] + (r[3] ? (r[2] ? '' : ' (بدون تعليم الكلمات)') : ' — جاري التجهيز ' + $store.player.ar(r[4]) + '٪')"></button>
                </template>
            </div>
        </div>
    </div>
</div>
@endif
