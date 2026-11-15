<div class="space-y-3" x-data="{ sheet: location.hash === '#split' }">
    <div class="flex justify-between items-center">
        <h1 class="m-0 text-xl font-bold">خريطة السور</h1>
        <x-help screen="map" />
    </div>
    {{-- UPDATE-03 W7 (design/Map.png): summary + status chips --}}
    <div class="bg-surface rounded-[24px] border border-line py-5 grid grid-cols-3 divide-x divide-x-reverse divide-line text-center">
        <div><div class="text-[30px] font-bold text-green leading-tight">{{ ar($summary['surahs']) }}</div><div class="text-[14px] text-muted">سورة محفوظة</div></div>
        <div><div class="text-[30px] font-bold text-gold-ink leading-tight">{{ ar($summary['review']) }}</div><div class="text-[14px] text-muted">محتاجة مراجعة</div></div>
        <div><div class="text-[30px] font-bold leading-tight">{{ $summary['strength'] === null ? '—' : ar($summary['strength']).'٪' }}</div><div class="text-[14px] text-muted">قوة الحفظ</div></div>
    </div>
    <div class="flex overflow-x-auto -mx-1 pb-1" role="group" aria-label="حالة السورة">
        @foreach (['' => 'الكل', 'learning' => 'بيتحفظ', 'review' => 'مراجعة', 'none' => 'لسه'] as $k => $l)
            <button type="button" wire:click="$set('st', '{{ $k }}')" aria-pressed="{{ $st === $k ? 'true' : 'false' }}"
                class="mx-1 flex-shrink-0 min-h-[52px] px-6 rounded-full text-[17px] font-bold {{ $st === $k ? 'bg-deep text-on-deep' : 'bg-surface border-[1.5px] border-pill-line' }}">{{ $l }}</button>
        @endforeach
    </div>

    {{-- legend in words — UPDATE-03 W7: folded under the summary (the approved design leads with summary → chips → rows) --}}
    <details class="bg-surface rounded-tile">
    <summary class="min-h-[48px] px-3 flex items-center font-bold text-[15px] cursor-pointer">دليل الألوان</summary>
    <div class="grid grid-cols-2 gap-x-3 gap-y-1 p-2.5 pt-0 text-[14px]">
        @foreach (['strong' => 'bg-green', 'review' => 'bg-gold', 'weak' => 'bg-red', 'none' => 'bg-sand'] as $k => $bg)
            <span class="flex items-center"><span class="w-3.5 h-3.5 rounded-[3px] ml-2 flex-shrink-0 {{ $bg }}"></span>{{ config('glossary.legend.'.$k) }}</span>
        @endforeach
        <span class="col-span-2 text-xs text-muted">كل مربع = جزء من السورة. {{ config('glossary.strength_hint') }}</span>
    </div>
    </details>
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
    <div x-show="sheet" x-cloak class="fixed top-0 bottom-0 left-0 right-0 z-40 bg-ink bg-opacity-40" x-on:click="sheet = false"></div>
    <div x-show="sheet" x-cloak role="dialog" aria-modal="true" aria-label="السورة" id="surah-card"
         class="fixed bottom-0 left-0 right-0 z-50 max-w-[640px] mx-auto max-h-[88vh] overflow-y-auto rounded-t-2xl" x-on:keydown.escape.window="sheet = false">
        <div class="relative"><button type="button" class="absolute top-2 left-2 w-12 h-12 z-10 text-muted" x-on:click="sheet = false" aria-label="إغلاق">✕</button>
        <livewire:app.surah-card :child="$child" :surah="$sel" :key="'card-'.$child->id" /></div>
    </div>

    @php($stateUi = ['strong' => ['متين', 'bg-mint text-accent', 'text-green', '#1E6B47'], 'review' => ['محتاجة مراجعة', 'bg-gold-soft text-gold-ink', 'text-gold-ink', '#E3A53A'],
        'weak' => ['بدأ ينساها', 'bg-red-soft text-red', 'text-red', '#B4310A'], 'learning' => ['بيتحفظ دلوقتي', 'bg-mint text-accent', 'text-accent', '#1E6B47'], 'none' => ['لسه', 'bg-paper text-muted', 'text-muted', '#DDD9CE']])
    <div class="space-y-2.5"
         x-data x-on:click="const b = $event.target.closest('[data-n]'); if (!b) return; Livewire.dispatch('pick-surah', { surah: +b.dataset.n }); sheet = true">
        @foreach ($rows as $r)
            @php($u = $stateUi[$r['state']])
            @php($active = $sel === $r['n'])
            {{-- UPDATE-08 W0 row: [number] [name + status · strength bar under the name] [▶ 44 px] — ▶ opens the Mushaf AT the surah and plays it --}}
            <div class="flex items-stretch rounded-[24px] bg-surface {{ $active ? 'border-2 border-green' : 'border border-line' }} {{ $r['state'] === 'none' ? 'opacity-75' : '' }}" wire:key="rw-{{ $r['n'] }}">
            <button type="button" wire:key="row-{{ $r['n'] }}" data-n="{{ $r['n'] }}" aria-label="سورة {{ $r['name'] }} — {{ $u[0] }}" class="flex-1 min-w-0 text-right p-4 pl-2">
                <span class="flex items-center">
                    <span class="w-14 h-14 rounded-[18px] flex items-center justify-center text-[19px] font-bold flex-shrink-0 ml-4 {{ $u[1] }}">{{ ar($r['n']) }}</span>
                    <span class="flex-1 min-w-0">
                        <span class="flex items-baseline"><span class="text-[20px] font-bold leading-tight truncate">{{ $r['name'] }}</span>
                            @if ($r['avg'] !== null)<span class="mr-auto text-[14px] font-bold {{ $u[2] }}">{{ ar((int) round($r['avg'] * 100)) }}٪</span>@endif</span>
                        <span class="block text-[15px] {{ $u[2] }}">{{ $u[0] }}@if ($r['state'] === 'learning') · {{ ar($r['memAyat']) }} من {{ ar($r['ayat']) }} آية@elseif ($r['state'] === 'none') · {{ ar($r['ayat']) }} آية@endif</span>
                        @if ($r['avg'] !== null)
                            <span class="block w-full h-2.5 rounded-full bg-track overflow-hidden mt-1.5" aria-hidden="true"><span class="block h-2.5 rounded-full" style="width: {{ max(6, (int) round($r['avg'] * 100)) }}%; background: {{ $u[3] }}"></span></span>
                        @endif
                    </span>
                </span>
                @if ($active || $r['state'] === 'learning')
                    <span class="flex mt-3 -mx-[3px]" aria-hidden="true">
                        @foreach ($r['cells'] as $c)<span class="flex-1 mx-[3px] h-3 rounded-full" style="background: {{ ['strong' => '#1E6B47', 'review' => '#E3A53A', 'weak' => '#B4310A', 'none' => '#E4E1D8'][$c] ?? '#E4E1D8' }}"></span>@endforeach
                    </span>
                @endif
            </button>
            @if (\App\Services\Audio\Audio::available())
                <a href="{{ \App\Support\MushafLink::url($child, $r['n']) }}" wire:navigate class="self-center ml-3 w-11 h-11 flex-shrink-0 rounded-full bg-mint text-accent flex items-center justify-center" aria-label="افتح سورة {{ $r['name'] }} في المصحف واسمعها">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 4v16l13-8z"/></svg></a>
            @endif
            </div>
        @endforeach
        @if ($canMore)
            <div x-data x-init="if ('IntersectionObserver' in window) { const o = new IntersectionObserver((e) => { if (e[0].isIntersecting) { $wire.more(); } }); o.observe($el); }">
                <button type="button" wire:click="more" class="w-full min-h-[48px] text-sm font-bold text-accent">المزيد</button>
            </div>
        @endif
    </div>
    <livewire:app.history :child="$child" :key="'hist-'.$child->id" lazy />
</div>
