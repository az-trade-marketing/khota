@props(['placeholder' => 'ابحث…'])
<input type="search" wire:model.live.debounce.400ms="search" placeholder="{{ $placeholder }}" aria-label="بحث"
       class="min-h-[44px] rounded-btn border border-pill-line bg-surface px-3 w-full lg:w-72">
