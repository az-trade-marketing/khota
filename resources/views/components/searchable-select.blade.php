{{-- THE one searchable select (Arabic normalisation: أ/إ/آ→ا, ة→ه, ى→ي, tashkeel, digits). Zero deps (Alpine).
     Usage: <x-searchable-select wire:model="halaqa_id" :options="[id => label]" placeholder="..." /> --}}
@props(['options' => [], 'placeholder' => 'اختار…', 'nullable' => true, 'id' => null])
@php($opts = collect($options)->map(fn ($l, $v) => ['v' => (string) $v, 'l' => (string) $l])->values())
<div x-data="khotaSelect(@js($opts), @js($nullable))" x-modelable="value" {{ $attributes->whereStartsWith('wire:model') }} class="relative" @click.outside="open = false" @keydown.escape="open = false">
    <button type="button" @click="open = !open; $nextTick(() => $refs.q && $refs.q.focus())" id="{{ $id }}"
            class="w-full min-h-[44px] rounded-btn border border-pill-line bg-surface px-3 text-right flex items-center justify-between">
        <span x-text="label() || @js($placeholder)" :class="value ? '' : 'text-muted'"></span>
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
    </button>
    <div x-show="open" x-cloak class="absolute z-30 mt-1 w-full bg-surface border border-line rounded-btn shadow-sm max-h-64 overflow-y-auto">
        <input x-ref="q" x-model="q" type="search" placeholder="ابحث…" class="w-full border-b border-line px-3 min-h-[44px]" @keydown.enter.prevent="pickFirst()">
        <template x-if="nullable"><button type="button" class="block w-full text-right px-3 min-h-[40px] text-muted hover:bg-paper" @click="pick(null)">— بدون —</button></template>
        <template x-for="o in filtered()" :key="o.v">
            <button type="button" class="block w-full text-right px-3 min-h-[40px] hover:bg-paper" :class="o.v === String(value) ? 'bg-mint font-bold' : ''" @click="pick(o.v)" x-text="o.l"></button>
        </template>
        <div x-show="filtered().length === 0" class="px-3 py-2 text-sm text-muted">مفيش نتايج</div>
    </div>
</div>
