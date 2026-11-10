@php
    $tint = ['strong' => 'bg-mint', 'review' => 'bg-gold-soft', 'weak' => 'bg-red-soft', 'none' => ''];
    $dot = ['strong' => 'text-green', 'review' => 'text-gold', 'weak' => 'text-red', 'none' => 'hidden'];
    $cur = null;
@endphp
<div class="space-y-3" x-data="{ sel: null, pick: false, q: '' }">
    <div class="flex justify-between items-center">
        <h1 class="m-0 text-xl font-bold">المصحف</h1>
        <x-pill :on="$overlay" wire:click="toggleOverlay">لون الحفظ: {{ $overlay ? 'شغال' : 'مقفول' }}</x-pill>
    </div>

    {{-- Navigation: mode, surah picker, juz / hizb jump --}}
    <div class="flex flex-wrap items-center -m-[3px]">
        <x-pill class="m-[3px]" :on="$mode === 'surah'" wire:click="setMode('surah')">بالسورة</x-pill>
        <x-pill class="m-[3px]" :on="$mode === 'page'" wire:click="setMode('page')">بالصفحة</x-pill>
        <button type="button" class="m-[3px] min-h-[36px] px-3 rounded-full text-[13px] font-bold border-[1.5px] border-deep bg-white text-deep" x-on:click="pick = true; $nextTick(() => $refs.sq.focus())">
            سورة {{ app(\App\Services\Quran\QuranRepo::class)->name($surah) }} ▾</button>
        <select aria-label="انتقل لجزء" class="m-[3px] min-h-[36px] rounded-full text-[13px] font-bold border-[1.5px] border-pill-line bg-white px-2" x-on:change="$wire.goJuz(+$event.target.value); $event.target.value = ''">
            <option value="">الجزء…</option>@for ($j = 1; $j <= 30; $j++)<option value="{{ $j }}">الجزء {{ ar($j) }}</option>@endfor
        </select>
        <select aria-label="انتقل لحزب" class="m-[3px] min-h-[36px] rounded-full text-[13px] font-bold border-[1.5px] border-pill-line bg-white px-2" x-on:change="$wire.goHizb(+$event.target.value); $event.target.value = ''">
            <option value="">الحزب…</option>@for ($h = 1; $h <= 60; $h++)<option value="{{ $h }}">الحزب {{ ar($h) }}</option>@endfor
        </select>
    </div>

    @if ($mode === 'page')
        <div class="flex items-center justify-between bg-white rounded-tile px-2 py-1">
            <button type="button" class="min-h-[44px] px-3 text-sm font-bold text-deep disabled:opacity-40" wire:click="goPage({{ $page + 1 }})" @disabled($page >= 604)>الصفحة التالية</button>
            <span class="text-sm">صفحة {{ ar($page) }} @if ($pageJuz)· الجزء {{ ar($pageJuz) }}@endif</span>
            <button type="button" class="min-h-[44px] px-3 text-sm font-bold text-deep disabled:opacity-40" wire:click="goPage({{ $page - 1 }})" @disabled($page <= 1)>السابقة</button>
        </div>
    @endif

    {{-- The page --}}
    <div class="bg-page border-[3px] border-double border-ornament rounded-md px-3.5 pt-3.5 pb-[18px]" wire:loading.class="opacity-60" wire:target="goSurah,goPage,goJuz,goHizb,setMode">
        <div class="font-quran text-[24px] leading-[2.1] text-justify text-ink"
             x-on:click="const el = $event.target.closest('[data-k]'); if (el) { sel = el.dataset.k; $wire.openAyah(el.dataset.k); }">
            @foreach ($ayat as $a)
                @if ($a['a'] === 1)
                    @if ($cur !== null)</div><div class="font-quran text-[24px] leading-[2.1] text-justify text-ink">@endif
                    <div class="bg-deep text-banner-gold rounded text-center py-1.5 my-2 font-quran text-xl font-bold relative" role="heading" aria-level="2">سورة {{ app(\App\Services\Quran\QuranRepo::class)->name($a['s']) }}
                        @if ($audio)<button type="button" class="absolute top-0 bottom-0 left-2 w-10 font-sans text-base" aria-label="شغّل السورة" x-on:click.stop="$dispatch('khota-play', { surah: {{ $a['s'] }}, child: {{ auth()->check() ? $child->id : 'null' }} })">▶</button>@endif</div>
                    @if ($a['s'] !== 1 && $a['s'] !== 9)
                        <div class="text-center font-quran text-[22px] my-1">{{ $basmala }}</div>
                    @endif
                @endif
                @php($cur = $a['s'])
                @php($k = $a['s'].':'.$a['a'])
                @php($c = $overlayMap[$k] ?? 'none')
                <span data-k="{{ $k }}" class="cursor-pointer rounded px-[3px] mx-[1px] {{ ! $lite ? ($tint[$c] ?? '') : '' }}"
                      :class="sel === '{{ $k }}' ? '!bg-gold-soft shadow-[inset_0_-2px_0_#B7862B]' : ''"><span data-t>{{ $a['t'] }}</span>@if ($lite && $overlay)<span class="{{ $dot[$c] }} text-sm align-top">●</span>@endif <span class="text-ornament text-[18px]">﴿{{ ar($a['a']) }}﴾</span></span>
            @endforeach
        </div>
        @if ($canMore)
            <div x-data x-init="if ('IntersectionObserver' in window) { const o = new IntersectionObserver((e) => { if (e[0].isIntersecting) { o.disconnect(); $wire.more(); } }, { rootMargin: '400px' }); o.observe($el); }" class="text-center mt-2">
                <button type="button" wire:click="more" class="min-h-[44px] px-4 text-sm font-bold text-deep">باقي السورة</button>
            </div>
        @endif
    </div>

    <div class="bg-white rounded-btn px-3 py-2.5 text-[13px] text-text-2">
        @if ($info)
            الآية {{ ar($info['a']) }} · {{ $info['strength'] === null ? 'لسه متحفظتش' : 'قوة الحفظ '.ar((int) round($info['strength'] * 100)).'٪ ('.\App\Services\Memory\Strength::CATS[$info['cat']]['label'].')' }}
        @else
            اضغط على أي آية تشوف قوة حفظها. الألوان بتظهر بس لو «لون الحفظ» شغال.
        @endif
    </div>

    <div class="flex">
        @if ($canTeach && \Illuminate\Support\Facades\Route::has('app.tasmee'))
            <a href="{{ route('app.tasmee', [$child, 'surah' => $surah]) }}" class="flex-1 min-h-[48px] flex items-center justify-center rounded-btn bg-deep text-paper text-sm font-bold">سمّع السورة دي</a>
        @endif
    </div>
    @if ($mode === 'surah')
        <div class="flex justify-between text-sm">
            @if ($surah < 114)<button type="button" class="min-h-[44px] px-2 font-bold text-deep" wire:click="goSurah({{ $surah + 1 }})">← سورة {{ app(\App\Services\Quran\QuranRepo::class)->name($surah + 1) }}</button>@else<span></span>@endif
            @if ($surah > 1)<button type="button" class="min-h-[44px] px-2 font-bold text-deep" wire:click="goSurah({{ $surah - 1 }})">سورة {{ app(\App\Services\Quran\QuranRepo::class)->name($surah - 1) }} →</button>@endif
        </div>
    @endif
    @if ($audio && $mode === 'surah')
        <div x-data="{ st: '', n: 0, t: 0 }" class="text-sm">
            <button type="button" class="min-h-[44px] font-bold text-deep" x-show="!st"
                    x-on:click="st = 'run'; window.khotaOffline.downloadSurah({{ $surah }}, {{ auth()->check() ? $child->id : 'null' }}, (a, b) => { n = a; t = b }).then(() => st = 'done').catch(() => st = 'err')">⬇ نزّل السورة للاستماع بدون نت</button>
            <span x-show="st === 'run'" x-text="'بيتنزل… ' + window.khotaDigits(n) + ' من ' + window.khotaDigits(t)"></span>
            <span x-show="st === 'done'" class="text-green" x-text="'اتنزلت ✓ — التلاوات المحفوظة: ' + window.khotaDigits(window.khotaOffline.usageMb()) + ' ميجا'"></span>
            <span x-show="st === 'err'" class="text-red">التنزيل فشل — جرّب تاني.</span>
        </div>
    @endif
    <p class="text-xs text-muted leading-[1.7]">نص المصحف: مشروع تنزيل <a href="http://tanzil.net" target="_blank" rel="noopener" class="underline">tanzil.net</a> — نُسخ كما هو بدون تعديل. الخط: Amiri Quran.</p>

    {{-- Surah picker sheet (search with Arabic normalisation) --}}
    <template x-if="pick">
        <div>
            <div class="fixed top-0 bottom-0 left-0 right-0 z-40 bg-ink bg-opacity-40" x-on:click="pick = false"></div>
            <div role="dialog" aria-modal="true" aria-label="اختار السورة" class="fixed bottom-0 left-0 right-0 z-50 bg-white rounded-t-2xl max-h-[80vh] flex flex-col max-w-[640px] mx-auto" x-on:keydown.escape.window="pick = false"
                 x-data="{ names: @js($names) }">
                <div class="p-3 border-b border-line"><input x-ref="sq" x-model="q" type="search" placeholder="ابحث باسم السورة أو رقمها" class="w-full min-h-[44px] rounded-btn border border-pill-line px-3"></div>
                <div class="overflow-y-auto p-2 grid grid-cols-2 gap-1">
                    <template x-for="s in names.filter(s => !q || String(s.n) === q.replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)) || window.khotaNorm(s.name).indexOf(window.khotaNorm(q)) !== -1)" :key="s.n">
                        <button type="button" class="min-h-[44px] rounded-btn text-right px-3 hover:bg-paper" x-on:click="pick = false; $wire.goSurah(s.n)">
                            <span class="text-muted text-xs ml-1" x-text="window.khotaDigits(s.n)"></span><span x-text="s.name"></span></button>
                    </template>
                </div>
            </div>
        </div>
    </template>

    {{-- Ayah sheet --}}
    @if ($info)
        <div class="fixed top-0 bottom-0 left-0 right-0 z-40 bg-ink bg-opacity-30" wire:click="$set('sheet', null)" x-on:click="sel = null"></div>
        <div role="dialog" aria-modal="true" aria-label="الآية" class="fixed bottom-0 left-0 right-0 z-50 bg-white rounded-t-2xl p-4 max-w-[640px] mx-auto space-y-3">
            <div class="flex justify-between items-center">
                <strong>سورة {{ $info['name'] }} · الآية {{ ar($info['a']) }}</strong>
                <button type="button" class="w-11 h-11 text-muted" wire:click="$set('sheet', null)" x-on:click="sel = null" aria-label="إغلاق">✕</button>
            </div>
            @php($cat = \App\Services\Memory\Strength::CATS[$info['cat']])
            <div class="flex items-center text-sm">
                <span class="w-3 h-3 rounded-[3px] ml-2" style="background: {{ $cat['color'] }}"></span>
                {{ $info['strength'] === null ? 'لسه متحفظتش' : 'قوة الحفظ '.ar((int) round($info['strength'] * 100)).'٪ — '.$cat['label'] }}
                @if ($info['last'])<span class="text-muted mr-2">· آخر مراجعة {{ \App\Support\Ar::date(\Illuminate\Support\Carbon::parse($info['last'])) }}</span>@endif
            </div>
            <div>
                <div class="text-xs font-bold text-muted mb-1">الأخطاء في الآية دي</div>
                @forelse ($info['errors'] as $e)
                    <span class="inline-block text-xs font-bold text-white rounded-full px-2 py-0.5 mb-1" style="background: {{ $e->color }}">{{ $e->name_ar }} · {{ \App\Support\Ar::date(\Illuminate\Support\Carbon::parse($e->recorded_at)) }}</span>
                @empty
                    <span class="text-xs text-muted">مفيش أخطاء متسجلة.</span>
                @endforelse
            </div>
            @if ($audio)
            <div class="flex">
                <button type="button" class="flex-1 min-h-[48px] rounded-btn border-[1.5px] border-deep text-deep text-sm font-bold" wire:click="$set('sheet', null)"
                        x-on:click="sel = null; $dispatch('khota-play', { surah: {{ $info['s'] }}, from: {{ $info['a'] }}, child: {{ auth()->check() ? $child->id : 'null' }} })">▶ استمع</button>
                <button type="button" class="flex-1 mr-2 min-h-[48px] rounded-btn border-[1.5px] border-deep text-deep text-sm font-bold" wire:click="$set('sheet', null)"
                        x-on:click="sel = null; $dispatch('khota-play', { surah: {{ $info['s'] }}, from: {{ $info['a'] }}, to: {{ $info['a'] }}, child: {{ auth()->check() ? $child->id : 'null' }}, sheet: true, preset: { each: 5, pause: 1 } })">كرّر واحفظ</button>
            </div>
            @endif
            <div class="flex">
                @if ($canTeach && \Illuminate\Support\Facades\Route::has('app.tasmee'))
                    <a href="{{ route('app.tasmee', [$child, 'surah' => $info['s'], 'from' => $info['a']]) }}" class="flex-1 min-h-[48px] flex items-center justify-center rounded-btn bg-deep text-paper text-sm font-bold">سمّع من هنا</a>
                @endif
                @if (auth()->check() && \App\Services\Memory\SegmentationService::canEdit(auth()->user(), $child) && \Illuminate\Support\Facades\Route::has('app.split'))
                    <a href="{{ route('app.split', [$child, $info['s'], 'ayah' => $info['a']]) }}" class="mr-2 min-h-[48px] px-4 flex items-center justify-center rounded-btn border-[1.5px] border-deep text-deep text-sm font-bold">قسّم الآية</a>
                @endif
            </div>
        </div>
    @endif
</div>
