@props(['on' => false])
<button type="button" {{ $attributes->merge(['class' => 'min-h-[48px] px-4 rounded-full text-sm font-bold border-[1.5px] '.($on ? 'bg-deep border-deep text-on-deep' : 'bg-surface border-pill-line text-ink')]) }} aria-pressed="{{ $on ? 'true' : 'false' }}">{{ $slot }}</button>
