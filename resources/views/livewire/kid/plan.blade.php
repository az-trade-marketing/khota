<div class="space-y-3">
    <h1 class="text-2xl font-bold">خطتي النهارده</h1>
    @foreach ([['new', 'أحفظ جديد', 'bg-green'], ['near', 'أربط اللي حفظته', 'bg-gold'], ['far', 'أسقي الشجر العطشان', 'bg-red']] as [$k, $label, $sw])
        @php($items = $k === 'new' ? ($plan['new'] ? [$plan['new']] : []) : $plan[$k])
        @if ($items)
        <div class="bg-surface rounded-2xl p-3.5 space-y-2">
            <div class="flex items-center"><span class="w-3 h-3 rounded-[3px] ml-2 {{ $sw }}"></span><strong>{{ $label }}</strong></div>
            @foreach ($items as $it)
                <div class="flex items-center border border-line rounded-tile p-2">
                    <a href="{{ route('kid.mushaf', ['surah' => $it['surah']]) }}" class="flex-1 font-bold">سورة {{ $it['name'] }} <span class="text-xs text-muted font-normal">{{ ar($it['from']) }}–{{ ar($it['to']) }}</span></a>
                    @if (\App\Services\Audio\Audio::available())
                        <button type="button" class="min-h-[40px] px-3 rounded-btn bg-green text-white text-sm font-bold" x-on:click="$dispatch('khota-play', { surah: {{ $it['surah'] }}, from: {{ $it['from'] }}, to: {{ $it['to'] }}, preset: { each: {{ $k === 'new' ? 5 : 1 }}, pause: {{ $k === 'new' ? 1 : 0 }} } })">▶ اسمع</button>
                    @endif
                </div>
            @endforeach
        </div>
        @endif
    @endforeach
</div>
