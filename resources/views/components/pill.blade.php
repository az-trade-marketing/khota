@props(['on' => false])
<button type="button" {{ $attributes->merge(['class' => 'min-h-[36px] px-3 rounded-full text-[13px] font-bold border-[1.5px] '.($on ? 'bg-deep border-deep text-on-deep' : 'bg-surface border-pill-line text-ink')]) }} aria-pressed="{{ $on ? 'true' : 'false' }}">{{ $slot }}</button>
