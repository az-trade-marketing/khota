@props(['variant' => 'primary', 'type' => 'button', 'href' => null])
@php($cls = match ($variant) {
    'primary' => 'bg-deep text-paper border border-deep',
    'outline' => 'bg-white text-deep border-[1.5px] border-deep',
    'danger' => 'bg-white text-red border-[1.5px] border-red',
    'ghost' => 'bg-transparent text-deep border border-transparent',
    default => 'bg-deep text-paper',
} . ' inline-flex items-center justify-center min-h-[44px] px-4 rounded-btn text-sm font-bold disabled:opacity-50')
@if ($href)
<a href="{{ $href }}" {{ $attributes->merge(['class' => $cls]) }}>{{ $slot }}</a>
@else
<button type="{{ $type }}" {{ $attributes->merge(['class' => $cls]) }}>{{ $slot }}</button>
@endif
