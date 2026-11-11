@props(['screen'])
<a href="{{ route('help', ['screen' => $screen]) }}" {{ $attributes->merge(['class' => 'shrink-0 w-12 h-12 rounded-full border border-pill-line bg-surface flex items-center justify-center text-lg font-bold text-accent']) }} aria-label="إزاي أستخدم الشاشة دي">؟</a>
