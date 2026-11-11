<div class="space-y-3" x-data="{ sheet: false }">
    <div class="flex justify-between items-center">
        <h1 class="m-0 text-xl font-bold">خريطة السور</h1>
        <x-help screen="map" />
    </div>
    {{-- legend in words, always visible --}}
    <div class="grid grid-cols-2 gap-x-3 gap-y-1 bg-surface rounded-tile p-2.5 text-[14px]">
        @foreach (['strong' => 'bg-green', 'review' => 'bg-gold', 'weak' => 'bg-red', 'none' => 'bg-sand'] as $k => $bg)
            <span class="flex items-center"><span class="w-3.5 h-3.5 rounded-[3px] ml-2 flex-shrink-0 {{ $bg }}"></span>{{ config('glossary.legend.'.$k) }}</span>
        @endforeach
        <span class="col-span-2 text-xs text-muted">كل مربع = جزء من السورة. {{ config('glossary.strength_hint') }}</span>
    </div>
    @if ($weak)
        <div class="bg-gold-soft rounded-card p-3">
            <div class="text-[15px] font-bold text-gold-ink mb-2">محتاج مراجعة النهارده</div>
            <div class="flex flex-wrap -m-1">
                @foreach ($weak as $g)
                    <button type="button" class="m-1 min-h-[48px] px-3 rounded-btn bg-surface border border-line text-[15px] font-bold"
                            x-on:click="sheet = true; Livewire.dispatch('pick-surah', { surah: {{ $g['n'] }} })">{{ app(\App\Services\Quran\QuranRepo::class)->name($g['n']) }} {{ ar($g['from']) }}–{{ ar($g['to']) }}</button>
                @endforeach
            </div>
        </div>
    @endif
    <input type="search" wire:model.live.debounce.300ms="q" placeholder="ابحث باسم السورة" aria-label="ابحث باسم السورة" class="w-full min-h-[48px] rounded-btn border border-pill-line bg-surface px-3 text-[16px]">

    <div class="flex flex-wrap -m-[3px]">
        @foreach (\App\Livewire\App\SurahMap::FILTERS as $k => $label)
            <x-pill class="m-[3px]" :on="$filter === $k" wire:click="setFilter('{{ $k }}')">{{ $label }}</x-pill>
        @endforeach
        <select aria-label="اختار جزء" class="m-[3px] min-h-[48px] rounded-full text-[13px] font-bold border-[1.5px] px-2 {{ str_starts_with($filter, 'juz') ? 'bg-deep border-deep text-on-deep' : 'bg-surface border-pill-line' }}"
                x-on:change="$wire.setFilter('juz' + $event.target.value)">
            <option value="">جزء…</option>
            @for ($j = 1; $j <= 30; $j++)<option value="{{ $j }}" @selected($filter === 'juz'.$j)>الجزء {{ ar($j) }}</option>@endfor
        </select>
    </div>

    @if ($counts['strong'] + $counts['review'] + $counts['weak'] === 0)
        <div class="bg-gold-soft rounded-card p-4 space-y-2">
            <div class="text-base font-bold">لسه مفيش ولا جزء محفوظ لـ{{ $child->name }}</div>
            <div class="text-base">ابدأ من خطة النهارده: هي بتقولك يحفظ إيه، وبعد أول تسميع الخريطة بتتلوّن.</div>
            <a href="{{ route('app.plan', $child) }}" class="inline-flex items-center min-h-[48px] px-4 rounded-btn bg-deep text-on-deep text-base font-bold">افتح خطة النهارده</a>
        </div>
    @endif
    <div class="grid grid-cols-4 gap-1.5">
        @foreach (['strong' => ['bg-green', 'متين'], 'review' => ['bg-gold', 'يراجَع'], 'weak' => ['bg-red', 'بيتنسي'], 'none' => ['bg-sand', 'لسه']] as $k => [$bg, $l])
            <div class="bg-surface rounded-tile py-2 px-1 flex flex-col items-center">
                <span class="w-3 h-3 rounded-[3px] {{ $bg }}"></span>
                <strong class="text-base mt-0.5">{{ ar($counts[$k]) }}</strong>
                <span class="text-xs text-muted">{{ $l }}</span>
            </div>
        @endforeach
    </div>

    <div x-show="sheet" x-cloak class="fixed top-0 bottom-0 left-0 right-0 z-40 bg-ink bg-opacity-40" x-on:click="sheet = false"></div>
    <div x-show="sheet" x-cloak role="dialog" aria-modal="true" aria-label="السورة" id="surah-card"
         class="fixed bottom-0 left-0 right-0 z-50 max-w-[640px] mx-auto max-h-[88vh] overflow-y-auto rounded-t-2xl" x-on:keydown.escape.window="sheet = false">
        <div class="relative"><button type="button" class="absolute top-2 left-2 w-12 h-12 z-10 text-muted" x-on:click="sheet = false" aria-label="إغلاق">✕</button>
        <livewire:app.surah-card :child="$child" :surah="$sel" :key="'card-'.$child->id" /></div>
    </div>

    <div class="bg-surface rounded-card p-1.5"
         x-data x-on:click="const b = $event.target.closest('[data-n]'); if (!b) return; $el.querySelectorAll('[data-n].bg-mint').forEach((x) => x.classList.remove('bg-mint')); b.classList.add('bg-mint'); Livewire.dispatch('pick-surah', { surah: +b.dataset.n }); sheet = true">
        @foreach ($rows as $r)
            <button type="button" wire:key="row-{{ $r['n'] }}" data-n="{{ $r['n'] }}" aria-label="سورة {{ $r['name'] }}"
                    class="w-full flex items-center p-2 rounded-tile text-ink text-right {{ $sel === $r['n'] ? 'bg-mint' : '' }}">
                <span class="w-[74px] flex-shrink-0 flex flex-col text-right ml-2">
                    <span class="text-sm font-bold">{{ $r['name'] }}</span>
                    <span class="text-[11px] text-muted">{{ ar($r['n']) }} · {{ ar($r['ayat']) }} آية</span>
                </span>
                <span class="flex-1 grid gap-[3px]" style="grid-template-columns: repeat(auto-fill, 15px)">
                    @foreach ($r['cells'] as $c)<x-seg-cell :c="$c" />@endforeach
                </span>
            </button>
        @endforeach
        @if ($canMore)
            <div x-data x-init="if ('IntersectionObserver' in window) { const o = new IntersectionObserver((e) => { if (e[0].isIntersecting) { $wire.more(); } }); o.observe($el); }">
                <button type="button" wire:click="more" class="w-full min-h-[48px] text-sm font-bold text-accent">المزيد</button>
            </div>
        @endif
    </div>
    <livewire:app.history :child="$child" :key="'hist-'.$child->id" lazy />
</div>
