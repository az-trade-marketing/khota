@props(['variant' => 'primary', 'type' => 'button', 'href' => null])
@php($cls = match ($variant) {
    'primary' => 'bg-deep text-on-deep border border-deep',
    'outline' => 'bg-surface text-accent border-[1.5px] border-accent',
    'danger' => 'bg-surface text-red border-[1.5px] border-red',
    'ghost' => 'bg-transparent text-accent border border-transparent',
    default => 'bg-deep text-on-deep',
} . ' inline-flex items-center justify-center min-h-[48px] px-4 rounded-btn text-base font-bold disabled:opacity-50')
@if ($href)
<a href="{{ $href }}" {{ $attributes->merge(['class' => $cls]) }}>{{ $slot }}</a>
@else
<button type="{{ $type }}" {{ $attributes->merge(['class' => $cls]) }}>{{ $slot }}</button>
@endif
