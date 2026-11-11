<div class="bg-surface rounded-card p-3.5 space-y-2">
    <div class="flex items-center justify-between"><strong class="text-[15px]">ورد استماع</strong>
        @if ($this->canSet() && $reciters->isNotEmpty())<button type="button" wire:click="create" class="text-sm font-bold text-accent min-h-[48px]">+ ورد جديد</button>@endif</div>
    @forelse ($tasks as $t)
        @php($pct = $t->repeat_range ? min(100, (int) round($t->done_repeats / $t->repeat_range * 100)) : 0)
        <div class="flex items-center border-t border-line pt-2 text-sm">
            <span class="w-12 h-12 rounded-full flex items-center justify-center text-xs font-bold ml-2 flex-shrink-0 {{ $t->completed_at ? 'bg-mint text-accent' : 'bg-paper' }}">{{ $t->completed_at ? '✓' : \App\Support\Ar::pct($pct) }}</span>
            <span class="flex-1 min-w-0"><span class="block font-bold">{{ $q->name($t->surah_no) }} {{ ar($t->ayah_from) }}–{{ ar($t->ayah_to) }}</span>
                <span class="block text-xs text-muted">كل آية ×{{ ar($t->repeat_each) }} · المدى ×{{ ar($t->repeat_range) }} · {{ $t->reciter?->name_ar ?? 'اختيار الطفل' }}@if ($t->due_date) · لحد {{ \App\Support\Ar::date($t->due_date) }}@endif</span></span>
            @if (! $t->completed_at && $reciters->isNotEmpty())
                <button type="button" class="min-h-[48px] px-3 rounded-btn bg-deep text-on-deep text-xs font-bold"
                        x-on:click="$dispatch('khota-play', { surah: {{ $t->surah_no }}, from: {{ $t->ayah_from }}, to: {{ $t->ayah_to }}, child: {{ $child->id }}, task: {{ $t->id }}, reciter: @js($t->reciter?->slug), preset: { each: {{ $t->repeat_each }}, range: {{ $t->repeat_range }}, pause: 1 } })">▶ ابدأ</button>
            @endif
        </div>
    @empty
        <div class="text-sm text-muted">{{ $reciters->isEmpty() ? 'لسه مفيش تلاوات متاحة — الإدارة بتجهزها.' : 'مفيش ورد استماع. اختار سورة ومدى وعدد مرات التكرار، والطفل هيلاقيه في بستانه.' }}</div>
    @endforelse
    <x-modal show="showForm" title="ورد استماع">
        <form wire:submit="save" class="space-y-3">
            <select wire:model="f.surah" class="w-full min-h-[48px] rounded-btn border border-pill-line bg-surface px-2" aria-label="السورة">@foreach ($surahs as $n => $s)<option value="{{ $n }}">{{ ar($n) }} · {{ $s }}</option>@endforeach</select>
            <div class="grid grid-cols-2 gap-2"><x-input type="number" label="من آية" model="f.from" /><x-input type="number" label="لحد آية" model="f.to" /></div>
            <div class="grid grid-cols-2 gap-2"><x-input type="number" label="كرّر كل آية" model="f.each" /><x-input type="number" label="كرّر المدى كله" model="f.range" /></div>
            <x-input type="date" label="لحد إمتى" model="f.due" />
            <select wire:model="f.reciter" class="w-full min-h-[48px] rounded-btn border border-pill-line bg-surface px-2" aria-label="القارئ"><option value="">اختيار الطفل</option>@foreach ($reciters as $slug => $n)<option value="{{ $slug }}">{{ $n }}</option>@endforeach</select>
            <x-btn type="submit" class="w-full">حفظ</x-btn>
        </form>
    </x-modal>
</div>
