@props(['title' => null, 'sub' => null])
<section {{ $attributes->merge(['class' => 'bg-surface rounded-card border border-line p-4 lg:p-5']) }}>
    @if ($title)
        <div class="flex items-baseline justify-between mb-3">
            <h2 class="text-base font-bold">{{ $title }}</h2>
            @if ($sub)<span class="text-xs text-muted">{{ $sub }}</span>@endif
        </div>
    @endif
    {{ $slot }}
</section>
