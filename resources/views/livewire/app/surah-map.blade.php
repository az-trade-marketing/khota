<div class="space-y-3">
    <div class="flex justify-between items-baseline">
        <h1 class="m-0 text-xl font-bold">خريطة السور</h1>
        <span class="text-[13px] text-muted">كل مربع = مقطع</span>
    </div>

    <div class="flex flex-wrap -m-[3px]">
        @foreach (\App\Livewire\App\SurahMap::FILTERS as $k => $label)
            <x-pill class="m-[3px]" :on="$filter === $k" wire:click="setFilter('{{ $k }}')">{{ $label }}</x-pill>
        @endforeach
        <select aria-label="اختار جزء" class="m-[3px] min-h-[36px] rounded-full text-[13px] font-bold border-[1.5px] px-2 {{ str_starts_with($filter, 'juz') ? 'bg-deep border-deep text-on-deep' : 'bg-surface border-pill-line' }}"
                x-on:change="$wire.setFilter('juz' + $event.target.value)">
            <option value="">جزء…</option>
            @for ($j = 1; $j <= 30; $j++)<option value="{{ $j }}" @selected($filter === 'juz'.$j)>الجزء {{ ar($j) }}</option>@endfor
        </select>
    </div>

    <div class="grid grid-cols-4 gap-1.5">
        @foreach (['strong' => ['bg-green', 'متين'], 'review' => ['bg-gold', 'يراجَع'], 'weak' => ['bg-red', 'بيتنسي'], 'none' => ['bg-sand', 'لسه']] as $k => [$bg, $l])
            <div class="bg-surface rounded-tile py-2 px-1 flex flex-col items-center">
                <span class="w-3 h-3 rounded-[3px] {{ $bg }}"></span>
                <strong class="text-base mt-0.5">{{ ar($counts[$k]) }}</strong>
                <span class="text-[11px] text-muted">{{ $l }}</span>
            </div>
        @endforeach
    </div>

    <div id="surah-card">
        <livewire:app.surah-card :child="$child" :surah="$sel" :key="'card-'.$child->id" />
    </div>

    <div class="bg-surface rounded-card p-1.5"
         x-data x-on:click="const b = $event.target.closest('[data-n]'); if (!b) return; $el.querySelectorAll('[data-n].bg-mint').forEach((x) => x.classList.remove('bg-mint')); b.classList.add('bg-mint'); Livewire.dispatch('pick-surah', { surah: +b.dataset.n }); document.getElementById('surah-card').scrollIntoView({ block: 'nearest' })">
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
                <button type="button" wire:click="more" class="w-full min-h-[44px] text-sm font-bold text-accent">المزيد</button>
            </div>
        @endif
    </div>
    <livewire:app.history :child="$child" :key="'hist-'.$child->id" lazy />
</div>
