{{-- UPDATE-07 W2 surah head, frame A (approved 2026-11-13 13:25): gold double-line frame with 8-point stars, inline SVG
     (no image, no font download), stretches to the page width, ~54 px high; the title «سورة …» in the Quran text font
     (already on the page); colours from CSS variables → light + dark. Same component everywhere a surah starts. --}}
@props(['name', 'surah' => null])
<div {{ $attributes->merge(['class' => 'khota-sf relative flex items-center justify-center']) }} role="heading" aria-level="2" aria-label="سورة {{ $name }}">
    <svg class="absolute inset-0 w-full h-full" viewBox="0 0 340 54" preserveAspectRatio="none" aria-hidden="true" focusable="false">
        <path d="M30 8 H310 L326 27 L310 46 H30 L14 27 Z" fill="none" stroke="var(--sf-frame)" stroke-width="1.6" vector-effect="non-scaling-stroke"/>
        <path d="M36 13 H304 L316 27 L304 41 H36 L24 27 Z" fill="none" stroke="var(--sf-dash)" stroke-width=".8" stroke-dasharray="2 3" vector-effect="non-scaling-stroke"/>
    </svg>
    {{-- the stars sit ON the frame's tips (x = 14 / 326 of 340 → 4.12 %), whatever the page width --}}
    @foreach (['right: calc(4.12% - 11px)', 'left: calc(4.12% - 11px)'] as $pos)
        <svg class="absolute top-1/2 -translate-y-1/2" style="{{ $pos }}" width="22" height="22" viewBox="0 0 22 22" aria-hidden="true" focusable="false">
            <polygon points="11,1 13.4,5.3 18.1,3.9 16.7,8.6 21,11 16.7,13.4 18.1,18.1 13.4,16.7 11,21 8.6,16.7 3.9,18.1 5.3,13.4 1,11 5.3,8.6 3.9,3.9 8.6,5.3" fill="var(--sf-frame)"/>
        </svg>
    @endforeach
    <span class="relative font-quran khota-sf-title">سورة&#x2002;{{ $name }}</span>
    {{ $slot }}
</div>
