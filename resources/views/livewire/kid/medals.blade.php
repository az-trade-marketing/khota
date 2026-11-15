{{-- UPDATE-08 W4 «أوسمتي» — the child's own medals only (never peers), no print / share / links out --}}
<div class="space-y-4">
    <h1 class="text-2xl font-bold">أوسمتي 🏅</h1>
    <div class="grid grid-cols-2 gap-3">
        @foreach ($medals as $m)
            <div class="bg-surface rounded-2xl border-2 {{ $m['earned'] ? 'border-gold' : 'border-dashed border-pill-line' }} p-3 flex flex-col items-center text-center">
                <x-medal :m="$m" :size="96" :locked="! $m['earned']" />
                <div class="font-bold text-[17px] mt-1">{{ $m['name'] }}</div>
                @if ($m['earned'])
                    <div class="text-[13px] text-green font-bold">خدته ✓</div>
                @else
                    <div class="w-full mt-1" role="progressbar" aria-valuemin="0" aria-valuemax="{{ $m['target'] }}" aria-valuenow="{{ $m['cur'] }}" aria-label="{{ $m['hint'] }}">
                        <div class="h-2.5 bg-track rounded-full overflow-hidden"><div class="h-2.5 bg-gold rounded-full" style="width: {{ $m['target'] ? round(100 * $m['cur'] / $m['target']) : 0 }}%"></div></div>
                        <div class="text-[13px] text-gold-ink mt-1">{{ $m['hint'] }}</div>
                    </div>
                @endif
            </div>
        @endforeach
    </div>
</div>
