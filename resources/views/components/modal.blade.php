{{-- Accessible modal/sheet driven by a Livewire boolean (no native dialogs). --}}
@props(['show', 'title'])
<div x-data="{ open: @entangle($show).live }" x-show="open" x-cloak class="fixed top-0 bottom-0 left-0 right-0 z-40 flex items-end lg:items-center justify-center" @keydown.escape.window="open = false">
    <div class="absolute top-0 bottom-0 left-0 right-0 bg-ink bg-opacity-40" @click="open = false"></div>
    <div role="dialog" aria-modal="true" aria-label="{{ $title }}" class="relative bg-surface w-full lg:max-w-2xl rounded-t-2xl lg:rounded-card max-h-[90vh] overflow-y-auto p-5">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-bold">{{ $title }}</h2>
            <button type="button" class="w-11 h-11 flex items-center justify-center rounded-btn text-muted" @click="open = false" aria-label="إغلاق">✕</button>
        </div>
        {{ $slot }}
    </div>
</div>
