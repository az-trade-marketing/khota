@props(['size' => 22, 'color' => null, 'withDar' => true])
@php($dar = $settings->get('dar_name'))
<span {{ $attributes->merge(['class' => 'inline-flex items-center']) }} style="color: {{ $color ?? 'rgb(var(--c-deep))' }}">
    <svg width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" aria-hidden="true" class="ml-1.5" fill="currentColor">
        <ellipse cx="8" cy="15.5" rx="2.6" ry="4.2" transform="rotate(-12 8 15.5)"/><circle cx="6.2" cy="9.4" r="1"/><circle cx="8.3" cy="8.8" r="1"/><circle cx="10.2" cy="9.6" r="0.9"/>
        <ellipse cx="16" cy="9.5" rx="2.6" ry="4.2" transform="rotate(12 16 9.5)"/><circle cx="14" cy="3.6" r="0.9"/><circle cx="16" cy="2.9" r="1"/><circle cx="18" cy="3.5" r="1"/>
    </svg>
    @if ($logo = \App\Services\Brand::logo())<img src="{{ $logo }}" alt="" class="ml-1.5" style="height: {{ $size + 4 }}px; width: auto">@endif
    <span class="font-bold" style="font-size: {{ $size }}px; line-height: 1">{{ \App\Services\Brand::name() }}</span>
    @if ($withDar && $dar)
        <span class="font-medium opacity-80 mr-1.5" style="font-size: {{ max(12, $size - 8) }}px">· {{ $dar }}</span>
    @endif
</span>
