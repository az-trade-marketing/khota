@php($cls = ['present' => 'bg-green border-green text-white', 'late' => 'bg-gold border-gold text-accent', 'absent' => 'bg-red border-red text-white', 'excused' => 'bg-muted border-muted text-white'])
<div class="space-y-3" x-data="{ m: @js((object) $marks) }">
    <div class="flex items-center justify-between">
        <h1 class="text-xl font-bold">الحضور · {{ $halaqa->name }}</h1>
        <input type="date" wire:model.live="date" class="min-h-[44px] rounded-btn border border-pill-line bg-surface px-2 text-sm" aria-label="التاريخ">
    </div>
    @unless ($isDay)<div class="bg-gold-soft text-gold-ink rounded-btn p-2 text-sm">اليوم ده مش من أيام الحلقة.</div>@endunless
    @if ($canMark)
        <button type="button" wire:click="allPresent" x-on:click="@foreach ($children as $c) if (!m[{{ $c->id }}]) m[{{ $c->id }}] = 'present'; @endforeach"
                class="w-full min-h-[48px] rounded-btn bg-deep text-on-deep font-bold">الكل حاضر (للي لسه متعلّمش)</button>
    @endif
    <div class="bg-surface rounded-card divide-y divide-line">
        @foreach ($children as $c)
            <div class="flex items-center p-2.5" wire:key="att-{{ $c->id }}">
                <span class="flex-1 font-bold text-[15px] truncate">{{ $c->name }}</span>
                @foreach (\App\Models\Attendance::STATUSES as $k => $l)
                    <button type="button" @disabled(! $canMark)
                            x-on:click="m[{{ $c->id }}] = '{{ $k }}'; $wire.mark({{ $c->id }}, '{{ $k }}')"
                            :class="m[{{ $c->id }}] === '{{ $k }}' ? '{{ $cls[$k] }}' : 'bg-surface border-pill-line text-ink'"
                            class="mr-1 min-h-[44px] min-w-[52px] px-1.5 rounded-btn border-[1.5px] text-xs font-bold">{{ $l }}</button>
                @endforeach
            </div>
        @endforeach
    </div>
    <div class="text-xs text-muted">كل ضغطة بتتحفظ على طول. «بعذر» بيتحسب حضور في التقييم.</div>
</div>
