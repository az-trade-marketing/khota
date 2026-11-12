@php
    $tint = ['strong' => 'bg-mint', 'review' => 'bg-gold-soft', 'weak' => 'bg-red-soft', 'none' => ''];
    $dot = ['strong' => 'text-green', 'review' => 'text-gold', 'weak' => 'text-red', 'none' => 'hidden'];
    $kidMode = ! auth()->check();
@endphp
<div class="space-y-2"
     x-data="{
        sel: null, pick: false, q: '', zoom: +(localStorage.getItem('khota-mz') || 0), x0: 0, y0: 0,
        wide: false, singleFs: 0, ro: null,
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
            const avail = Math.max(320, window.innerHeight - el.getBoundingClientRect().top - (window.innerWidth >= 1024 ? 40 : 150));
            if ($wire.spread) { // never shrink text to fit two pages: each page keeps the single-page size and scrolls
                el.style.fontSize = ((this.singleFs || +(localStorage.getItem('khota-mfs') || 26)) + this.zoom * 3) + 'px'; el.style.maxHeight = avail + 'px';
                return;
            }
            let fs = 30; el.style.maxHeight = ''; el.style.fontSize = fs + 'px';
            while (fs > 15 && el.scrollHeight > avail) { fs--; el.style.fontSize = fs + 'px' }
            this.singleFs = fs; try { localStorage.setItem('khota-mfs', fs) } catch (e) {}
            if (this.zoom > 0) { el.style.fontSize = (fs + this.zoom * 3) + 'px'; el.style.maxHeight = avail + 'px' }
        },
        setZoom(d) { this.zoom = Math.max(0, Math.min(4, this.zoom + d)); localStorage.setItem('khota-mz', this.zoom); this.$nextTick(() => this.fit()) },
        follow(k) {
            if (!$store.player || !$store.player.follow || !k) return;
            if (!document.querySelector('[data-k=&quot;' + k + '&quot;]')) { const [s, a] = k.split(':'); $wire.goAyah(+s, +a) }
        },
        back() { $store.player.follow = true; this.follow($store.player.current()); const el = document.querySelector('.khota-playing'); if (el) el.scrollIntoView({ block: 'center' }) },
     }"
     x-init="$nextTick(() => { watchArea(); fit(); restoreLast() })"
     @if ($public) x-effect="saveLast($wire.page)" @endif
     x-on:resize.window.debounce.200ms="fit()"
     x-on:khota-ayah.window="follow($event.detail.k)"
     x-on:keydown.window="if ($event.target.tagName === 'INPUT' || $event.target.tagName === 'SELECT') return; if ($event.key === 'ArrowLeft') manual(() => $wire.flip(1)); if ($event.key === 'ArrowRight') manual(() => $wire.flip(-1))">

    <div class="flex justify-between items-center">
        <h1 class="m-0 text-xl font-bold">المصحف</h1>
        <div class="flex items-center">
            <x-help screen="mushaf" class="ml-1" />
            <button type="button" class="w-12 h-12 rounded-full border border-pill-line bg-surface text-sm font-bold" x-on:click="setZoom(-1)" aria-label="تصغير الخط">أ-</button>
            <button type="button" class="w-12 h-12 rounded-full border border-pill-line bg-surface text-sm font-bold mr-1" x-on:click="setZoom(1)" aria-label="تكبير الخط">أ+</button>
            <button type="button" x-show="wide" x-cloak x-on:click="toggleSpread()" :aria-pressed="$wire.spread ? 'true' : 'false'"
                class="mr-1 min-h-[48px] px-3 rounded-full text-[13px] font-bold border-[1.5px]" :class="$wire.spread ? 'bg-deep border-deep text-on-deep' : 'bg-surface border-pill-line'">صفحتين جنب بعض</button>
            @if ($child)<x-pill class="mr-1" :on="$overlay" wire:click="toggleOverlay">ثبات الحفظ: {{ $overlay ? 'ظاهر' : 'مخفي' }}</x-pill>@endif
        </div>
    </div>

    {{-- Navigation: surah picker, juz / hizb, page number --}}
    <div class="flex flex-wrap items-center -m-[3px]">
        <button type="button" class="m-[3px] min-h-[48px] px-3 rounded-full text-[13px] font-bold border-[1.5px] border-accent bg-surface text-accent" x-on:click="pick = true; $nextTick(() => $refs.sq && $refs.sq.focus())">
            سورة {{ collect($pages)->flatMap(fn ($p) => $p['surahs'])->unique()->map(fn ($s) => $quran->name($s))->implode(' · ') }} ▾</button>
        <select aria-label="انتقل لجزء" class="m-[3px] min-h-[48px] rounded-full text-[13px] font-bold border-[1.5px] border-pill-line bg-surface px-2" x-on:change="manual(() => $wire.goJuz(+$event.target.value)); $event.target.value = ''">
            <option value="">الجزء…</option>@for ($j = 1; $j <= 30; $j++)<option value="{{ $j }}">الجزء {{ ar($j) }}</option>@endfor
        </select>
        <select aria-label="انتقل لحزب" class="m-[3px] min-h-[48px] rounded-full text-[13px] font-bold border-[1.5px] border-pill-line bg-surface px-2" x-on:change="manual(() => $wire.goHizb(+$event.target.value)); $event.target.value = ''">
            <option value="">الحزب…</option>@for ($h = 1; $h <= 60; $h++)<option value="{{ $h }}">الحزب {{ ar($h) }}</option>@endfor
        </select>
        <form class="m-[3px] flex items-center" x-on:submit.prevent="manual(() => $wire.goPage(+window.khotaWestern($refs.pg.value)))">
            <input x-ref="pg" inputmode="numeric" placeholder="اذهب لصفحة" aria-label="اذهب لصفحة" class="w-28 min-h-[48px] rounded-full border-[1.5px] border-pill-line bg-surface px-3 text-[13px]">
        </form>
    </div>

    {{-- Pages (RTL: the odd page on the right in a spread). Swipe: finger left→right = next page. --}}
    <div class="flex items-stretch" wire:key="pages-{{ $first }}-{{ count($pages) }}"
         x-init="$nextTick(() => { fit(); if ($store.player && $store.player.on) $store.player.remark() })"
         x-on:touchstart.passive="x0 = $event.touches[0].clientX; y0 = $event.touches[0].clientY"
         x-on:touchend="const dx = $event.changedTouches[0].clientX - x0, dy = $event.changedTouches[0].clientY - y0; if (Math.abs(dx) > 60 && Math.abs(dx) > Math.abs(dy) * 1.5) manual(() => $wire.flip(dx > 0 ? 1 : -1))">
        <div x-ref="pages" class="flex-1 flex items-stretch overflow-y-auto" style="font-size: 26px" wire:loading.class="opacity-60" wire:target="flip,goPage,goSurah,goJuz,goHizb,goAyah">
        @foreach ($pages as $pi => $pg)
            @php($qf = config('quran-fonts'))
            @php($glyph = fn (int $s) => mb_chr($qf['surah'][$s] ?? 0x20))
            {{-- UPDATE-03 W6 (design/Mushaf.png): KFGQPC surah title · الحزب · الجزء; band + calligraphic basmala at surah starts --}}
            <div class="flex-1 min-w-0 bg-page border border-ornament rounded-[22px] px-3 sm:px-5 pt-2 pb-3 flex flex-col shadow-sm {{ $pi ? 'mr-2' : '' }}" data-page="{{ $pg['page'] }}">
                <div class="flex justify-between items-center text-[13px] font-sans font-bold text-gold-ink pb-1 mb-1" aria-hidden="false">
                    <span class="kfg-alt text-accent font-bold text-[1.25em]">{{ collect($pg['surahs'])->map(fn ($s) => 'سورة '.$quran->name($s))->implode(' · ') }}</span><span class="kfg-inline font-sn text-accent" style="font-size: 2.1em" aria-label=""{{ collect($pg['surahs'])->map(fn ($s) => 'سورة '.$quran->name($s))->implode(' · ') }}">{{ $glyph($pg['surahs'][0] ?? 1) }}</span>
                    <span class="flex items-center" aria-label="الحزب {{ $pg['hizb'] }}"><span class="kfg-alt ml-1">الحزب</span><span class="kfg-inline font-qs ml-1" style="font-size: 1.7em">{{ mb_chr($qf['symbols']['hizb']) }}</span>{{ ar($pg['hizb']) }}</span>
                    <span class="flex items-center" aria-label="الجزء {{ $pg['juz'] }}"><span class="kfg-alt ml-1">الجزء</span><span class="kfg-inline font-qs ml-1" style="font-size: 1.7em">{{ mb_chr($qf['symbols']['juz']) }}</span>{{ ar($pg['juz']) }}</span>
                </div>
                <div class="font-quran leading-[2.05] text-justify text-quran flex-1"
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
                        @if (isset($pg['quarters'][$k]) && ! ($a['a'] === 1))<span class="font-sans text-[11px] text-ornament align-middle mx-1">{{ \App\Services\Quran\MushafData::quarterLabel($pg['quarters'][$k]) }}</span>@endif
                        @php($c = $overlayMap[$k] ?? 'none')
                        <span data-k="{{ $k }}" class="cursor-pointer rounded px-[2px] {{ ! $lite ? ($tint[$c] ?? '') : '' }}"
                              :class="sel === '{{ $k }}' ? '!bg-gold-soft shadow-[inset_0_-2px_0_#B7862B]' : ''"><span data-t>{{ $a['t'] }}</span>@if ($lite && $overlay)<span class="{{ $dot[$c] }} text-sm align-top">●</span>@endif <span class="text-ornament" aria-label="آية {{ $a['a'] }}">۝{{ ar($a['a']) }}</span></span>
                    @endforeach
                </div>
                <div class="text-center pt-2"><span class="inline-block min-w-[56px] px-4 py-0.5 rounded-full border border-gold text-gold-ink font-sans font-bold text-[14px]">{{ ar($pg['page']) }}</span></div>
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
    @endif
    <p class="text-xs text-muted leading-[1.7]">نص المصحف: مشروع تنزيل <a href="http://tanzil.net" target="_blank" rel="noopener" class="underline">tanzil.net</a> — نُسخ كما هو بدون تعديل. الخط: Digital Khatt · خطوط مجمع الملك فهد لطباعة المصحف الشريف (<a href="{{ route('about') }}#rights" class="underline">الحقوق</a>). الآيات في كل صفحة زي مصحف المدينة؛ تقسيم السطور بيتلف طبيعي.</p>

    {{-- Surah picker (search with Arabic normalisation) → jumps to the surah's first page --}}
    <template x-if="pick">
        <div>
            <div class="fixed top-0 bottom-0 left-0 right-0 z-40 bg-ink bg-opacity-40" x-on:click="pick = false"></div>
            <div role="dialog" aria-modal="true" aria-label="اختار السورة" class="fixed bottom-0 left-0 right-0 z-50 bg-surface rounded-t-2xl max-h-[80vh] flex flex-col max-w-[640px] mx-auto" x-on:keydown.escape.window="pick = false" x-data="{ names: @js($names) }">
                <div class="p-3 border-b border-line"><input x-ref="sq" x-model="q" type="search" placeholder="ابحث باسم السورة أو رقمها" class="w-full min-h-[48px] rounded-btn border border-pill-line px-3"></div>
                <div class="overflow-y-auto p-2 grid grid-cols-2 gap-1">
                    <template x-for="s in names.filter(s => !q || String(s.n) === window.khotaWestern(q) || window.khotaNorm(s.name).indexOf(window.khotaNorm(q)) !== -1)" :key="s.n">
                        <button type="button" class="min-h-[48px] rounded-btn text-right px-3 hover:bg-paper" x-on:click="pick = false; manual(() => $wire.goSurah(s.n))">
                            <span class="text-muted text-xs ml-1" x-text="window.khotaDigits(s.n)"></span><span x-text="s.name"></span><span class="text-muted text-xs mr-1" x-text="'ص ' + window.khotaDigits(s.p)"></span></button>
                    </template>
                </div>
            </div>
        </div>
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
            @if ($audio)
            <div class="flex">
                <button type="button" class="flex-1 min-h-[48px] rounded-btn border-[1.5px] border-accent text-accent text-sm font-bold" wire:click="$set('sheet', null)"
                        x-on:click="sel = null; $dispatch('khota-play', { surah: {{ $info['s'] }}, from: {{ $info['a'] }}, child: {{ ($kidMode || ! $child) ? 'null' : $child->id }} })">▶ اسمع</button>
                <button type="button" class="flex-1 mr-2 min-h-[48px] rounded-btn border-[1.5px] border-accent text-accent text-sm font-bold" wire:click="$set('sheet', null)"
                        x-on:click="sel = null; $dispatch('khota-play', { surah: {{ $info['s'] }}, from: {{ $info['a'] }}, to: {{ $info['a'] }}, child: {{ ($kidMode || ! $child) ? 'null' : $child->id }}, sheet: true, preset: { each: 5, pause: 1 } })">كرّر واحفظ</button>
            </div>
            @endif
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
