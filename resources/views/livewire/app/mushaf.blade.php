@php
    $tint = ['strong' => 'bg-mint', 'review' => 'bg-gold-soft', 'weak' => 'bg-red-soft', 'none' => ''];
    $dot = ['strong' => 'text-green', 'review' => 'text-gold', 'weak' => 'text-red', 'none' => 'hidden'];
    $kidMode = ! auth()->check();
@endphp
<div class="space-y-2"
     x-data="{
        sel: null, pick: false, q: '', zoom: +(localStorage.getItem('khota-mz') || 0), x0: 0, y0: 0,
        wide: false, singleFs: 0, ro: null, fsOpen: false, navOpen: false, navTab: 'surah', immersive: false,
        // UPDATE-04 W1: S (0) = the page fits the screen; M/L/XL (1–3) = bigger text in «قراءة متصلة» (the card grows, never overflows)
        sizes: ['ص', 'م', 'ك', 'ك+'],
        // UPDATE-05-ADD1: free listening + search for everyone (never tied to a plan / goal / tasmee)
        srOpen: false, srQ: '', srBusy: false, srRes: null, srP: 1,
        childId: {{ ($kidMode || ! $child) ? 'null' : $child->id }},
        listen(d) { window.dispatchEvent(new CustomEvent('khota-play', { detail: Object.assign({ child: this.childId }, d) })) },
        playPage() {
            if ($store.player && $store.player.on) { $store.player.toggle(); return }
            const el = document.querySelector('[data-page] [data-k]'); if (!el) return; const [s, a] = el.dataset.k.split(':');
            this.listen({ surah: +s, from: +a });
        },
        playJuz(ranges) { const [f, ...rest] = ranges; this.listen({ surah: f[0], from: f[1], to: f[2], chain: rest.map((r) => ({ surah: r[0], from: r[1], to: r[2] })) }) },
        search(more) {
            const q = this.srQ.trim(); if (!q) { this.srRes = null; return }
            this.srP = more ? this.srP + 1 : 1; this.srBusy = true;
            fetch('/quran-search?q=' + encodeURIComponent(q) + '&p=' + this.srP, { headers: { Accept: 'application/json' } }).then((r) => r.json()).then((j) => {
                this.srRes = more && this.srRes ? Object.assign(j, { items: this.srRes.items.concat(j.items) }) : j; this.srBusy = false;
            }).catch(() => { this.srBusy = false });
        },
        goNav(n) { this.srOpen = false; if (n.type === 'page') manual(() => $wire.goPage(n.page)); else if (n.type === 'juz') manual(() => $wire.goJuz(n.juz)); else if (n.type === 'surah') manual(() => $wire.goSurah(n.s)); else manual(() => $wire.goAyah(n.s, n.a)) },
        copyRef(t) { try { navigator.clipboard.writeText(t).then(() => window.dispatchEvent(new CustomEvent('toast', { detail: { msg: 'اتنسخ: ' + t } }))) } catch (e) {} },
        // UPDATE-05 W4: ONE page per screen always; «قراءة متصلة» (pages one after another) is a separate option, OFF by default
        flowOpt: (() => { try { return localStorage.getItem('khota-flowopt') === '1' } catch (e) { return false } })(),
        toggleFlowOpt() { this.flowOpt = !this.flowOpt; try { localStorage.setItem('khota-flowopt', this.flowOpt ? '1' : '0') } catch (e) {} $wire.setFlow(this.flowOpt); this.$nextTick(() => this.fit()) },
        /** justified on BOTH edges; the last line too when it is well filled and the page does not end a surah */
        justifyLast() {
            document.querySelectorAll('.khota-flow').forEach((el) => {
                el.style.textAlignLast = 'auto';
                if (el.dataset.end === '1') return;
                const ks = el.querySelectorAll('[data-k]'); const last = ks[ks.length - 1]; if (!last) return;
                const rs = last.getClientRects(); const lr = rs[rs.length - 1]; const cr = el.getBoundingClientRect();
                if (lr && cr.width && (cr.right - lr.left) / cr.width > 0.6) el.style.textAlignLast = 'justify';
            });
        },
        toggleImmersive(e) { if (e.target.closest('[data-k], button, a, input, select')) return; this.immersive = !this.immersive; document.body.classList.toggle('khota-immersive', this.immersive) },
        // UPDATE-03 W2: the spread depends on the READING AREA's own width (ResizeObserver, Chrome 64+), never the viewport
        watchArea() {
            const area = this.$el; // the component root is stable across page flips and spans the reading column
            const apply = (w) => {
                this.wide = w >= 900;
                let want = $wire.spreadPref; try { if (!{{ auth()->check() ? 'true' : 'false' }}) want = localStorage.getItem('khota-spread') === '1' } catch (e) {}
                const on = this.wide && want;
                if (on !== $wire.spread) $wire.setSpread(on); else this.$nextTick(() => this.fit());
            };
            if (window.ResizeObserver) { this.ro = new ResizeObserver((es) => apply(es[0].contentRect.width)); this.ro.observe(area) } else apply(0); // no RO → single page
        },
        // UPDATE-03 W3: a guest's last page lives in the browser (no server writes); a deep link wins
        restoreLast() {
            if (!{{ $public ? 'true' : 'false' }} || {{ $fromLink ? 'true' : 'false' }}) return;
            try { const l = +localStorage.getItem('khota-pm-last'); if (l > 1 && l !== $wire.page) $wire.goPage(l) } catch (e) {}
        },
        saveLast(p) { try { localStorage.setItem('khota-pm-last', p) } catch (e) {} },
        toggleSpread() {
            const on = !$wire.spread;
            try { localStorage.setItem('khota-spread', on ? '1' : '0') } catch (e) {}
            $wire.setSpread(on, true);
        },
        playing() { return $store.player && $store.player.on && $store.player.playing },
        manual(fn) { if (this.playing()) $store.player.follow = false; fn() },
        fit() {
            const el = this.$refs.pages; if (!el) return;
            el.style.maxHeight = '';
            if (this.zoom > 0 || $wire.spread) { // bigger text / spread: the card grows with the text — never overflow, never inner scroll
                const base = this.singleFs || +(localStorage.getItem('khota-mfs') || 24);
                el.style.fontSize = (base + (this.zoom > 0 ? 4 + this.zoom * 4 : 0)) + 'px';
                this.$nextTick(() => this.justifyLast());
                return;
            }
            const avail = Math.max(320, window.innerHeight - el.getBoundingClientRect().top - (window.innerWidth >= 600 ? 124 : 132));
            // UPDATE-06 W1: each try is a full re-layout of shaped Arabic text (a long task on a slow phone) → try the last size
            // first (neighbour pages: 2 layouts), else a binary search (≤ 5) instead of up to 15 linear steps
            const fits = (f) => { el.style.fontSize = f + 'px'; return el.scrollHeight <= avail };
            let lo = 15, hi = 30, fs = 15; const c = +(localStorage.getItem('khota-mfs') || 0);
            if (c >= lo && c <= hi && fits(c) && (c === hi || !fits(c + 1))) fs = c;
            else { while (lo <= hi) { const m = (lo + hi) >> 1; if (fits(m)) { fs = m; lo = m + 1 } else hi = m - 1 } }
            el.style.fontSize = fs + 'px';
            this.singleFs = fs; try { localStorage.setItem('khota-mfs', fs) } catch (e) {}
            this.justifyLast();
        },
        setZoom(d, abs) {
            const z = Math.max(0, Math.min(3, abs === undefined ? this.zoom + d : abs));
            const was = this.zoom; this.zoom = z; localStorage.setItem('khota-mz', z);
            this.$nextTick(() => this.fit())
        },
        follow(k) {
            if (!$store.player || !$store.player.follow || !k) return;
            if (!document.querySelector('[data-k=&quot;' + k + '&quot;]')) { const [s, a] = k.split(':'); $wire.goAyah(+s, +a) }
        },
        back() { $store.player.follow = true; this.follow($store.player.current()); const el = document.querySelector('.khota-playing'); if (el) el.scrollIntoView({ block: 'center' }) },
     }"
     x-init="if (zoom > 3) zoom = 3; if (flowOpt !== $wire.flow) $wire.setFlow(flowOpt); $nextTick(() => { watchArea(); fit(); restoreLast() })"
     @if ($public) x-effect="saveLast($wire.page)" @endif
     x-on:resize.window.debounce.200ms="fit()"
     x-on:khota-ayah.window="follow($event.detail.k)"
     x-on:keydown.window="if ($event.target.tagName === 'INPUT' || $event.target.tagName === 'SELECT') return; if ($event.key === 'ArrowLeft') manual(() => $wire.flip(1)); if ($event.key === 'ArrowRight') manual(() => $wire.flip(-1))">

    {{-- UPDATE-04 W1: ONE 48 px row — [surah · page ▾] · child · Aa · ثبات الحفظ · صفحتين · ؟ --}}
    @php($curNames = collect($pages)->flatMap(fn ($p) => $p['surahs'])->unique()->map(fn ($s) => $quran->name($s))->implode(' · '))
    <div data-khota-topbar class="sticky top-0 z-20 bg-paper -mx-4 px-2 h-12 flex items-center" style="padding-top: env(safe-area-inset-top)">
        <button type="button" class="h-10 px-3 rounded-full bg-surface border border-line text-[14px] font-bold flex items-center min-w-0 flex-1" x-on:click="navOpen = true; navTab = 'surah'" aria-haspopup="dialog">
            <span class="truncate">{{ $curNames }} · ص {{ ar($first) }}</span><span class="mr-1 text-muted" aria-hidden="true">▾</span></button>
        @if ($child && ! $kidMode)
            <button type="button" class="w-10 h-10 mr-1.5 rounded-full bg-gold text-on-gold font-bold flex-shrink-0" x-on:click="$dispatch('khota-open-sheet')" aria-label="اختار الطفل — {{ $child->name }}">{{ $child->initial() }}</button>
        @endif
        @if ($audio)
            <button type="button" class="w-10 h-10 mr-1.5 rounded-full bg-gold text-on-gold flex items-center justify-center flex-shrink-0" x-on:click="playPage()" :aria-label="$store.player && $store.player.playing ? 'وقّف' : 'استمع من الصفحة دي'">
                <svg x-show="!($store.player && $store.player.playing)" width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 4v16l13-8z"/></svg>
                <svg x-show="$store.player && $store.player.playing" x-cloak width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6 4h4v16H6zM14 4h4v16h-4z"/></svg></button>
        @endif
        <button type="button" class="w-10 h-10 mr-1.5 rounded-[12px] bg-surface border border-line flex items-center justify-center flex-shrink-0" x-on:click="srOpen = true; $nextTick(() => $refs.srq && $refs.srq.focus())" aria-label="ابحث في المصحف">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg></button>
        <div class="relative mr-1.5">
            <button type="button" class="w-10 h-10 rounded-[12px] bg-surface border border-line text-[15px] font-bold" x-on:click="fsOpen = !fsOpen" :aria-expanded="fsOpen ? 'true' : 'false'" aria-label="حجم الخط">Aa</button>
            <div x-show="fsOpen" x-cloak x-on:click.outside="fsOpen = false" class="absolute left-0 top-12 z-30 bg-surface border border-line rounded-[16px] shadow-lg p-3 w-[230px]">
                <div class="text-[13px] font-bold mb-2">حجم الخط</div>
                <div class="flex items-center">
                    <button type="button" class="w-10 h-10 rounded-full border border-pill-line font-bold" x-on:click="setZoom(-1)" aria-label="أصغر">−</button>
                    <input type="range" min="0" max="3" step="1" :value="zoom" x-on:input="setZoom(0, +$event.target.value)" class="flex-1 mx-2" aria-label="حجم الخط">
                    <button type="button" class="w-10 h-10 rounded-full border border-pill-line font-bold" x-on:click="setZoom(1)" aria-label="أكبر">+</button>
                </div>
                <div class="text-[12px] text-muted mt-1" x-text="zoom === 0 ? 'الصفحة كاملة على الشاشة' : 'خط أكبر — الصفحة نفسها بتنزل لتحت'"></div>
                <label class="flex items-center justify-between mt-3 pt-2 border-t border-line min-h-[44px] cursor-pointer">
                    <span class="text-[13px] font-bold">قراءة متصلة<span class="block text-[11px] font-normal text-muted">الصفحات ورا بعض لتحت</span></span>
                    <button type="button" role="switch" :aria-checked="flowOpt ? 'true' : 'false'" x-on:click="toggleFlowOpt()" class="min-h-[36px] px-3 rounded-full text-[12px] font-bold border-[1.5px]" :class="flowOpt ? 'bg-deep border-deep text-on-deep' : 'border-pill-line'" x-text="flowOpt ? 'شغالة' : 'مقفولة'"></button>
                </label>
            </div>
        </div>
        @if ($child)
            <button type="button" wire:click="toggleOverlay" class="w-10 h-10 mr-1.5 rounded-[12px] border flex items-center justify-center {{ $overlay ? 'bg-mint border-green text-accent' : 'bg-surface border-line text-muted' }}"
                aria-pressed="{{ $overlay ? 'true' : 'false' }}" aria-label="ثبات الحفظ: {{ $overlay ? 'ظاهر' : 'مخفي' }}">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12zM12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z"/></svg></button>
        @endif
        <button type="button" x-show="wide" x-cloak x-on:click="toggleSpread()" :aria-pressed="$wire.spread ? 'true' : 'false'" aria-label="صفحتين جنب بعض"
            class="w-10 h-10 mr-1.5 rounded-[12px] border flex items-center justify-center" :class="$wire.spread ? 'bg-deep border-deep text-on-deep' : 'bg-surface border-line'">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 5h8v14H3zM13 5h8v14h-8z"/></svg></button>
        <x-help screen="mushaf" class="mr-1.5 !w-10 !h-10" />
    </div>

    {{-- UPDATE-05-ADD1 «ابحث في المصحف» --}}
    <div x-show="srOpen" x-cloak class="fixed inset-0 z-40 bg-ink bg-opacity-40" x-on:click="srOpen = false"></div>
    <div x-show="srOpen" x-cloak role="dialog" aria-modal="true" aria-label="ابحث في المصحف" x-on:keydown.escape.window="srOpen = false"
         class="fixed bottom-0 inset-x-0 z-50 bg-surface rounded-t-[22px] max-h-[88vh] flex flex-col max-w-[680px] mx-auto">
        <form class="p-3 flex border-b border-line" x-on:submit.prevent="search()">
            <input x-ref="srq" x-model="srQ" type="search" enterkeyhint="search" placeholder="كلمة أو جملة · سورة الكهف · البقرة ٢٥٥ · صفحة ٥٠" aria-label="ابحث في المصحف" class="flex-1 min-h-[48px] rounded-btn border border-pill-line px-3 text-[16px]" x-on:input.debounce.400ms="search()">
            <button class="mr-2 min-h-[48px] px-4 rounded-btn bg-deep text-on-deep font-bold">ابحث</button>
        </form>
        <div class="overflow-y-auto p-3 space-y-2">
            <div x-show="srBusy" class="text-sm text-muted">بيدوّر…</div>
            <template x-if="srRes && srRes.nav">
                <button type="button" class="w-full min-h-[52px] rounded-btn bg-mint text-accent font-bold text-right px-4" x-on:click="goNav(srRes.nav)" x-text="'افتح ' + srRes.nav.label + (srRes.nav.page ? ' · ص ' + window.khotaDigits(srRes.nav.page) : '')"></button>
            </template>
            <template x-for="it in (srRes ? srRes.items : [])" :key="it.s + ':' + it.a">
                <div class="bg-paper rounded-btn p-3">
                    <div class="font-quran text-[20px] leading-[2] text-quran" style="word-spacing: .18em" dir="rtl"><template x-for="(w, i) in it.w" :key="i"><span :class="it.hl.indexOf(i) !== -1 ? 'khota-sel rounded' : ''" x-text="w + ' '"></span></template></div>
                    <div class="flex items-center mt-1 text-[13px]">
                        <span class="flex-1 text-muted" x-text="it.name + ' ' + window.khotaDigits(it.a) + ' · ص ' + window.khotaDigits(it.page)"></span>
                        @if ($audio)<button type="button" class="min-h-[40px] px-3 rounded-btn text-accent font-bold" :aria-label="'استمع ' + it.name + ' ' + it.a" x-on:click="listen({ surah: it.s, from: it.a, to: it.a })">▶</button>@endif
                        <button type="button" class="min-h-[40px] px-3 rounded-btn border border-accent text-accent font-bold" x-on:click="srOpen = false; manual(() => $wire.goAyah(it.s, it.a))">افتح في المصحف</button>
                    </div>
                </div>
            </template>
            <div x-show="srRes && !srBusy && !srRes.nav && srRes.items.length === 0" class="text-sm text-muted">مفيش نتايج — جرّب كلمة تانية.</div>
            <button type="button" x-show="srRes && srRes.more" class="w-full min-h-[48px] rounded-btn border border-pill-line font-bold" x-on:click="search(true)">نتايج أكتر</button>
        </div>
    </div>

    {{-- UPDATE-05-ADD1: the player is ALWAYS reachable — collapsed «استمع» bar while nothing plays (phones, tablets, desktop) --}}
    @if ($audio)
        <div x-show="!($store.player && $store.player.on)" x-cloak data-khota-idle class="fixed z-30 left-2 right-2 sm:left-3 sm:right-[124px] bottom-[calc(66px+env(safe-area-inset-bottom))] sm:bottom-3">
            <button type="button" class="w-full sm:w-auto sm:min-w-[260px] min-h-[48px] rounded-[16px] bg-deep text-on-deep font-bold flex items-center justify-center px-4 shadow-lg" x-on:click="playPage()">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" class="ml-2" aria-hidden="true"><path d="M7 4v16l13-8z"/></svg>استمع من الصفحة دي</button>
        </div>
    @endif

    {{-- immersive: tap the page outside the ayat (margins, header band, page number) hides the bars; this pill (or another tap) brings them back --}}
    <button type="button" x-show="immersive" x-cloak x-on:click="immersive = false; document.body.classList.remove('khota-immersive')" x-on:keydown.escape.window="immersive = false; document.body.classList.remove('khota-immersive')"
        class="fixed z-30 bottom-[76px] left-3 h-10 px-3 rounded-full bg-surface border border-line shadow text-[13px] font-bold opacity-90" style="margin-bottom: env(safe-area-inset-bottom)">إظهار الأزرار</button>

    {{-- navigation sheet: سورة / جزء / حزب / صفحة --}}
    <div x-show="navOpen" x-cloak class="fixed inset-0 z-40 bg-ink bg-opacity-40" x-on:click="navOpen = false"></div>
    <div x-show="navOpen" x-cloak x-data="{ names: @js($names) }" role="dialog" aria-modal="true" aria-label="انتقل في المصحف" x-on:keydown.escape.window="navOpen = false"
         class="fixed bottom-0 inset-x-0 z-50 bg-surface rounded-t-[22px] max-h-[82vh] flex flex-col max-w-[640px] mx-auto">
        <div class="grid grid-cols-4 p-2 border-b border-line">
            @foreach (['surah' => 'سورة', 'juz' => 'جزء', 'hizb' => 'حزب', 'page' => 'صفحة'] as $k => $l)
                <button type="button" class="min-h-[44px] mx-1 rounded-full font-bold text-[15px]" :class="navTab === '{{ $k }}' ? 'bg-deep text-on-deep' : 'bg-paper'" x-on:click="navTab = '{{ $k }}'">{{ $l }}</button>
            @endforeach
        </div>
        <div x-show="navTab === 'surah'" class="flex flex-col min-h-0">
            <div class="p-3"><input x-model="q" type="search" placeholder="ابحث باسم السورة أو رقمها" class="w-full min-h-[48px] rounded-btn border border-pill-line px-3" x-ref="sq"></div>
            <div class="overflow-y-auto px-2 pb-4 grid grid-cols-2 gap-1">
                <template x-for="s in names.filter(s => !q || String(s.n) === window.khotaWestern(q) || window.khotaNorm(s.name).indexOf(window.khotaNorm(q)) !== -1)" :key="s.n">
                    <div class="flex items-center rounded-btn hover:bg-paper">
                        <button type="button" class="flex-1 min-h-[48px] text-right px-3" x-on:click="navOpen = false; manual(() => $wire.goSurah(s.n))">
                            <span class="text-muted text-xs ml-1" x-text="window.khotaDigits(s.n)"></span><span x-text="s.name"></span></button>
                        @if ($audio)<button type="button" class="w-11 h-11 flex items-center justify-center text-accent" :aria-label="'استمع لسورة ' + s.name" x-on:click="navOpen = false; listen({ surah: s.n })">▶</button>@endif
                    </div>
                </template>
            </div>
        </div>
        <div x-show="navTab === 'juz'" class="overflow-y-auto p-3 grid grid-cols-2 gap-2">
            @for ($j = 1; $j <= 30; $j++)
                <div class="flex items-center rounded-btn bg-paper">
                    <button type="button" class="flex-1 min-h-[48px] text-right px-3 font-bold" x-on:click="navOpen = false; manual(() => $wire.goJuz({{ $j }}))">الجزء {{ ar($j) }}</button>
                    @if ($audio)<button type="button" class="w-11 h-11 flex items-center justify-center text-accent" aria-label="استمع للجزء {{ ar($j) }}" x-on:click="navOpen = false; playJuz(@js($juzRanges[$j] ?? []))">▶</button>@endif
                </div>
            @endfor
        </div>
        <div x-show="navTab === 'hizb'" class="overflow-y-auto p-3 grid grid-cols-6 gap-2">
            @for ($h = 1; $h <= 60; $h++)<button type="button" class="min-h-[48px] rounded-btn bg-paper font-bold" x-on:click="navOpen = false; manual(() => $wire.goHizb({{ $h }}))">{{ ar($h) }}</button>@endfor
        </div>
        <form x-show="navTab === 'page'" class="p-4 flex" x-on:submit.prevent="navOpen = false; manual(() => $wire.goPage(+window.khotaWestern($refs.pg.value)))">
            <input x-ref="pg" inputmode="numeric" placeholder="اذهب لصفحة (١–٦٠٤)" aria-label="اذهب لصفحة" class="flex-1 min-h-[52px] rounded-btn border border-pill-line px-3 text-[16px]">
            <button class="mr-2 min-h-[52px] px-5 rounded-btn bg-deep text-on-deep font-bold">اذهب</button>
        </form>
    </div>

    {{-- UPDATE-06 W1 «حمّل المصحف»: the full Mushaf fonts + text ONCE (then offline, never again) — never downloaded automatically --}}
    <div wire:ignore x-data="{ v: '{{ config('quran-pack.version') }}', show: false, st: '', pct: 0, mb: '', later: false,
            init() { setTimeout(() => this.boot(), 0) },
            boot() { if (!window.khotaPack) return; window.khotaPack.version = this.v; try { this.later = sessionStorage.getItem('khota-pack-later') === '1' } catch (e) {} this.show = !window.khotaPack.installed() && !this.later;
                if (this.show) fetch('/quran-pack/manifest.json').then((r) => r.json()).then((m) => this.mb = window.khotaDigits((Math.round(m.bytes * 0.8 / 104857.6) / 10).toFixed(1)).replace('.', '٫')).catch(() => {}) },
            go() { this.st = 'run'; window.khotaPack.install((d, t) => this.pct = Math.round(d / t * 100)).then(() => { this.st = 'done'; setTimeout(() => location.reload(), 900) }).catch(() => this.st = 'err') } }"
         x-show="show" x-cloak class="bg-mint rounded-[16px] px-3 py-2.5 text-[14px] flex items-center flex-wrap">
        <span class="flex-1 min-w-[180px] leading-6"><b>حمّل المصحف للاستخدام بدون نت</b><span x-show="mb" x-text="' — ' + mb + ' م.ب مرة واحدة'"></span>
            <span class="block text-[12px] text-muted">الخط الكامل وإطارات السور، ويفضل على الموبايل.</span></span>
        <template x-if="st !== 'run'"><span class="flex">
            <button type="button" class="min-h-[44px] px-4 rounded-btn bg-deep text-on-deep font-bold" x-on:click="go()" x-text="st === 'err' ? 'حاول تاني' : (st === 'done' ? 'اتحمّل ✓' : 'حمّل')"></button>
            <button type="button" class="min-h-[44px] px-3 text-muted" x-on:click="show = false; try { sessionStorage.setItem('khota-pack-later', '1') } catch (e) {}">بعدين</button></span></template>
        <div x-show="st === 'run'" class="w-full mt-1"><div class="h-2 bg-track rounded-full overflow-hidden"><div class="h-2 bg-green rounded-full transition-all" :style="'width:' + pct + '%'"></div></div>
            <span class="text-[12px] text-muted" x-text="'بيتحمّل… ' + window.khotaDigits(pct) + '٪'"></span></div>
    </div>

    {{-- Pages (RTL: the odd page on the right in a spread). Swipe: finger left→right = next page. --}}
    <div class="flex items-stretch relative khota-flip-in sm:px-9" wire:key="pages-{{ $first }}-{{ count($pages) }}"
         x-init="$nextTick(() => { fit(); if ($store.player && $store.player.on) $store.player.remark() })"
         x-on:touchstart.passive="x0 = $event.touches[0].clientX; y0 = $event.touches[0].clientY"
         x-on:touchend="const dx = $event.changedTouches[0].clientX - x0, dy = $event.changedTouches[0].clientY - y0; if (Math.abs(dx) > 60 && Math.abs(dx) > Math.abs(dy) * 1.5) manual(() => $wire.flip(dx > 0 ? 1 : -1))">
        {{-- UPDATE-05 W4: small ‹ › on tablet / desktop (phones swipe: finger left→right = next page) --}}
        <button type="button" class="hidden sm:flex absolute top-1/2 -translate-y-1/2 right-0 z-10 w-8 h-16 items-center justify-center rounded-[12px] bg-surface border border-line text-muted text-xl shadow-sm disabled:opacity-30" x-on:click="manual(() => $wire.flip(-1))" @disabled($first <= 1) aria-label="الصفحة اللي فاتت">›</button>
        <button type="button" class="hidden sm:flex absolute top-1/2 -translate-y-1/2 left-0 z-10 w-8 h-16 items-center justify-center rounded-[12px] bg-surface border border-line text-muted text-xl shadow-sm disabled:opacity-30" x-on:click="manual(() => $wire.flip(1))" @disabled($first >= 604) aria-label="الصفحة الجاية">‹</button>
        <div x-ref="pages" class="flex-1 flex {{ $flow ? 'flex-col' : 'items-stretch' }}" style="font-size: 26px" x-on:click="toggleImmersive($event)" wire:loading.class="opacity-60" wire:target="flip,goPage,goSurah,goJuz,goHizb,goAyah">
        @foreach ($pages as $pi => $pg)
            @php($qf = config('quran-fonts'))
            @php($glyph = fn (int $s) => mb_chr($qf['surah'][$s] ?? 0x20))
            {{-- UPDATE-03 W6 (design/Mushaf.png): KFGQPC surah title · الحزب · الجزء; band + calligraphic basmala at surah starts --}}
            @if ($flow && $pi)<div class="flex items-center my-3 text-[13px] text-muted font-sans" role="separator"><span class="flex-1 border-t border-line"></span><span class="mx-3">صفحة {{ ar($pg['page']) }}</span><span class="flex-1 border-t border-line"></span></div>@endif
            <div class="flex-1 min-w-0 bg-page border border-ornament rounded-[22px] px-3 sm:px-5 pt-2 pb-3 flex flex-col shadow-sm {{ $pi && ! $flow ? 'mr-2' : '' }}" data-page="{{ $pg['page'] }}">
                <div class="flex justify-between items-center text-[13px] font-sans font-bold text-gold-ink pb-1 mb-1" aria-hidden="false">
                    {{-- UPDATE-06 W1: plain text (the 1.1 MB KFGQPC surah-name font is no longer loaded for every page header) --}}
                    <span class="text-accent font-bold text-[1.2em] truncate">{{ collect($pg['surahs'])->map(fn ($s) => 'سورة '.$quran->name($s))->implode(' · ') }}</span>
                    <span class="font-sans text-muted text-[14px]" aria-label="صفحة {{ $pg['page'] }}">{{ ar($pg['page']) }}</span>
                    {{-- UPDATE-04 W2: the rub/hizb start on this page = a small Quran Symbols glyph in the header (never an inline word); the ayah itself carries ۞ from the text --}}
                    @foreach (collect($pg['quarters'])->take(1) as $qk => $qv)
                        @php($qpart = ($qv - 1) % 4)
                        <span class="flex items-center text-ornament" title="{{ \App\Services\Quran\MushafData::quarterLabel($qv) }}" aria-label="{{ \App\Services\Quran\MushafData::quarterLabel($qv) }} — آية {{ ar((int) explode(':', $qk)[1]) }}">
                            <span class="kfg-inline font-qs" style="font-size: 1.7em" aria-hidden="true">{{ mb_chr([$qf['symbols']['hizb'], $qf['symbols']['rub'], $qf['symbols']['thumn'], $qf['symbols']['rub']][$qpart]) }}</span>
                            <span class="kfg-alt text-[11px] font-normal" aria-hidden="true">۞ {{ ['حزب', 'ربع', 'نصف', '¾'][$qpart] }}</span></span>
                    @endforeach
                    <span class="flex items-center" aria-label="الجزء {{ $pg['juz'] }}">الجزء {{ ar($pg['juz']) }}</span>
                </div>
                {{-- UPDATE-04-ADD1: ONE natural inline flow (Tanzil-like): justify at the fitted size, right-aligned when bigger (no huge gaps) --}}
                @php($lastA = end($pg['ayat']))
                <div class="font-quran leading-[2.25] text-justify text-quran khota-flow" data-end="{{ $lastA && $lastA['a'] === $quran->ayatCount($lastA['s']) ? 1 : 0 }}"
                     x-on:click="const el = $event.target.closest('[data-k]'); if (el) { sel = el.dataset.k; $wire.openAyah(el.dataset.k); }">
                    @foreach ($pg['ayat'] as $a)
                        @if ($a['a'] === 1)
                            <div class="khota-band relative text-center my-2" role="heading" aria-level="2" aria-label="سورة {{ $quran->name($a['s']) }}">
                                <span class="kfg-block font-sh" style="font-size: min(6.2em, 21vw)" aria-hidden="true">{{ $glyph($a['s']) }}</span>
                                <span class="kfg-alt block bg-deep text-banner-gold rounded-[14px] py-1.5 font-bold" style="font-size: .8em">سورة {{ $quran->name($a['s']) }}</span>
                                @if ($audio)<button type="button" class="absolute top-0 bottom-0 left-1 w-11 font-sans text-base text-deep" aria-label="شغّل السورة" x-on:click.stop="$dispatch('khota-play', { surah: {{ $a['s'] }}, child: {{ ($kidMode || ! $child) ? 'null' : $child->id }} })">▶</button>@endif
                            </div>
                            @if ($a['s'] !== 1 && $a['s'] !== 9)<div class="kfg-alt text-center font-quran" style="font-size: .9em">{{ $basmala }}</div><div class="kfg-block text-center font-qs text-quran khota-basmala overflow-hidden" style="font-size: min(1.7em, 8.6vw); line-height: 1.6" aria-label="بسم الله الرحمن الرحيم">{{ mb_chr($qf['symbols']['basmala']) }}</div>@endif
                        @endif
                        @php($k = $a['s'].':'.$a['a'])
                        @php($c = $overlayMap[$k] ?? 'none')
                        {{-- the marker is glued to the last word (no-break space, no break opportunity) — it can never start a line or sit alone;
                             «ثبات الحفظ» colours the MARKER (no background blocks, no reflow when toggled) --}}
                        <span data-k="{{ $k }}" class="cursor-pointer"
                              :class="sel === '{{ $k }}' ? 'khota-sel' : ''"><span data-t>{{ $a['t'] }}</span><span class="khota-ayah-mark {{ $overlay && $c !== 'none' ? $dot[$c] : 'text-ornament' }}" aria-label="آية {{ $a['a'] }}{{ $overlay && $c !== 'none' ? ' — '.['strong' => 'متين', 'review' => 'محتاجة مراجعة', 'weak' => 'بدأ ينساها'][$c] : '' }}">&nbsp;۝{{ ar($a['a']) }}</span></span>
                    @endforeach
                </div>
            </div>
        @endforeach
        </div>
    </div>

    <div class="flex items-center justify-between">
        <button type="button" class="min-h-[48px] px-3 rounded-btn border border-pill-line bg-surface text-sm font-bold disabled:opacity-40" x-on:click="manual(() => $wire.flip(-1))" @disabled($first <= 1)>الصفحة اللي فاتت ›</button>
        <span class="text-sm text-muted">صفحة {{ ar($first) }}@if (count($pages) > 1)–{{ ar($first + 1) }}@endif من ٦٠٤</span>
        <button type="button" class="min-h-[48px] px-3 rounded-btn border border-pill-line bg-surface text-sm font-bold disabled:opacity-40" x-on:click="manual(() => $wire.flip(1))" @disabled($first + count($pages) > 604)>‹ الصفحة الجاية</button>
    </div>

    {{-- follow-the-recitation: the user flipped away while audio plays --}}
    <button type="button" x-cloak x-show="$store.player && $store.player.on && !$store.player.follow" x-on:click="back()"
            class="fixed left-4 right-4 bottom-36 z-30 mx-auto max-w-xs min-h-[48px] rounded-full bg-gold text-on-gold font-bold shadow">ارجع للآية اللي بتتقري</button>

    @if (! $kidMode && $canTeach && \Illuminate\Support\Facades\Route::has('app.tasmee'))
        <a href="{{ route('app.tasmee', [$child, 'surah' => $pages[0]['surahs'][0], 'from' => $pages[0]['ayat'][0]['a'] ?? 1]) }}" class="flex min-h-[48px] items-center justify-center rounded-btn bg-deep text-on-deep text-sm font-bold">سمّع من الصفحة دي</a>
    @endif
    @if ($audio)
        <div x-data="{ st: '', n: 0, t: 0 }" class="text-sm">
            <button type="button" class="min-h-[48px] font-bold text-accent" x-show="!st"
                    x-on:click="st = 'run'; window.khotaOffline.downloadSurah({{ $pages[0]['surahs'][0] }}, {{ ($kidMode || ! $child) ? 'null' : $child->id }}, (a, b) => { n = a; t = b }).then(() => st = 'done').catch(() => st = 'err')">⬇ نزّل سورة {{ $quran->name($pages[0]['surahs'][0]) }} للاستماع بدون نت</button>
            <span x-show="st === 'run'" x-text="'بيتنزل… ' + window.khotaDigits(n) + ' من ' + window.khotaDigits(t)"></span>
            <span x-show="st === 'done'" class="text-green" x-text="'اتنزلت ✓ — التلاوات المحفوظة: ' + window.khotaDigits(window.khotaOffline.usageMb()) + ' ميجا'"></span>
            <span x-show="st === 'err'" class="text-red">التنزيل فشل — جرّب تاني.</span>
        </div>
        {{-- UPDATE-06 W2 --}}
        <div x-data="{ st: '', n: 0, t: 0 }" class="text-sm">
            <button type="button" class="min-h-[48px] font-bold text-accent" x-show="!st"
                    x-on:click="st = 'run'; window.khotaOffline.downloadRanges(@js(collect($juzRanges[30] ?? [])->map(fn ($r) => ['surah' => $r[0], 'from' => $r[1], 'to' => $r[2]])->values()), {{ ($kidMode || ! $child) ? 'null' : $child->id }}, (a, b) => { n = a; t = b }).then(() => st = 'done').catch(() => st = 'err')">⬇ حمّل جزء عمّ للاستماع بدون نت</button>
            <span x-show="st === 'run'" x-text="'بيتنزل… ' + window.khotaDigits(n) + ' من ' + window.khotaDigits(t)"></span>
            <span x-show="st === 'done'" class="text-green">جزء عمّ اتنزل ✓</span>
            <span x-show="st === 'err'" class="text-red">التنزيل فشل — جرّب تاني.</span>
        </div>
    @endif
    <p class="text-xs text-muted leading-[1.7]">نص المصحف: مشروع تنزيل <a href="http://tanzil.net" target="_blank" rel="noopener" class="underline">tanzil.net</a> — نُسخ كما هو بدون تعديل. الخط: Digital Khatt · خطوط مجمع الملك فهد لطباعة المصحف الشريف (<a href="{{ route('about') }}#rights" class="underline">الحقوق</a>). الآيات في كل صفحة زي مصحف المدينة؛ تقسيم السطور بيتلف طبيعي.</p>
    </template>

    {{-- Ayah sheet --}}
    @if ($info)
        <div class="fixed top-0 bottom-0 left-0 right-0 z-40 bg-ink bg-opacity-30" wire:click="$set('sheet', null)" x-on:click="sel = null"></div>
        <div role="dialog" aria-modal="true" aria-label="الآية" class="fixed bottom-0 left-0 right-0 z-50 bg-surface rounded-t-2xl p-4 max-w-[640px] mx-auto space-y-3">
            <div class="flex justify-between items-center">
                <strong>سورة {{ $info['name'] }} · الآية {{ ar($info['a']) }}</strong>
                <button type="button" class="w-12 h-12 text-muted" wire:click="$set('sheet', null)" x-on:click="sel = null" aria-label="إغلاق">✕</button>
            </div>
            @if (empty($info['public']))
            @php($cat = \App\Services\Memory\Strength::CATS[$info['cat']])
            <div class="flex items-center text-sm">
                <span class="w-3 h-3 rounded-[3px] ml-2" style="background: {{ $cat['color'] }}"></span>
                {{ $info['strength'] === null ? 'لسه متحفظتش' : 'ثبات الحفظ '.ar((int) round($info['strength'] * 100)).'٪ — '.$cat['label'] }}
                @if ($info['last'])<span class="text-muted mr-2">· آخر مراجعة {{ \App\Support\Ar::date(\Illuminate\Support\Carbon::parse($info['last'])) }}</span>@endif
            </div>
            <div>
                <div class="text-xs font-bold text-muted mb-1">الغلطات في الآية دي</div>
                @forelse ($info['errors'] as $e)
                    <span class="inline-block text-xs font-bold text-white rounded-full px-2 py-0.5 mb-1" style="background: {{ $e->color }}">{{ $e->name_ar }} · {{ \App\Support\Ar::date(\Illuminate\Support\Carbon::parse($e->recorded_at)) }}</span>
                @empty
                    <span class="text-xs text-muted">مفيش غلطات متسجلة.</span>
                @endforelse
            </div>
            @endif
            @php($ref = 'سورة '.$quran->name($info['s']).' — آية '.ar($info['a']))
            <div class="grid grid-cols-2 gap-2">
                @if ($audio)
                    <button type="button" class="min-h-[48px] rounded-btn bg-gold text-on-gold text-sm font-bold" wire:click="$set('sheet', null)" x-on:click="sel = null; listen({ surah: {{ $info['s'] }}, from: {{ $info['a'] }} })">▶ استمع من هنا</button>
                    <button type="button" class="min-h-[48px] rounded-btn border-[1.5px] border-accent text-accent text-sm font-bold" wire:click="$set('sheet', null)" x-on:click="sel = null; listen({ surah: {{ $info['s'] }}, from: {{ $info['a'] }}, to: {{ $info['a'] }} })">استمع للآية دي بس</button>
                    <button type="button" class="min-h-[48px] rounded-btn border-[1.5px] border-accent text-accent text-sm font-bold" wire:click="$set('sheet', null)" x-on:click="sel = null; listen({ surah: {{ $info['s'] }}, from: {{ $info['a'] }}, to: {{ $info['a'] }}, sheet: true, preset: { each: 5, pause: 1 } })">كرّر واحفظ</button>
                @endif
                <button type="button" class="min-h-[48px] rounded-btn border-[1.5px] border-pill-line text-sm font-bold" wire:click="$set('sheet', null)" x-on:click="sel = null; srOpen = true; $nextTick(() => $refs.srq && $refs.srq.focus())">🔍 ابحث</button>
                <button type="button" class="min-h-[48px] rounded-btn border-[1.5px] border-pill-line text-sm font-bold col-span-2" x-on:click="copyRef(@js($ref))">انسخ مرجع الآية</button>
            </div>
            <div class="flex">
                @if (! $kidMode && $canTeach && \Illuminate\Support\Facades\Route::has('app.tasmee'))
                    <a href="{{ route('app.tasmee', [$child, 'surah' => $info['s'], 'from' => $info['a']]) }}" class="flex-1 min-h-[48px] flex items-center justify-center rounded-btn bg-deep text-on-deep text-sm font-bold">سمّع من هنا</a>
                @endif
                @if ($child && auth()->check() && \App\Services\Memory\SegmentationService::canEdit(auth()->user(), $child) && \Illuminate\Support\Facades\Route::has('app.split'))
                    <a href="{{ route('app.split', [$child, $info['s'], 'ayah' => $info['a']]) }}" class="mr-2 min-h-[48px] px-4 flex items-center justify-center rounded-btn border-[1.5px] border-accent text-accent text-sm font-bold">قسّم الآية</a>
                @endif
            </div>
        </div>
    @endif
</div>
