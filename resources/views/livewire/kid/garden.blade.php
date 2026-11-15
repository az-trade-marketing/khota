@php($first = explode(' ', $c->name)[0])
<div class="space-y-4">
    <div class="flex justify-between items-center">
        <div class="flex flex-col"><h1 class="m-0 text-2xl font-bold">بستان {{ $first }}</h1><span class="text-sm text-garden-ink">كل سورة حفظتها شجرة بتكبر</span></div>
        <div class="bg-surface rounded-card px-3 py-2 flex flex-col items-center"><span class="text-xl font-bold text-ornament">{{ ar($streak) }}</span><span class="text-[11px] text-muted">يوم متواصل</span></div>
    </div>

    <div class="bg-surface rounded-2xl p-3.5 text-sm leading-[1.7]">
        @if ($thisWeek > $lastWeek && $thisWeek > 0)
            <strong class="text-green">أحسن من الأسبوع اللي فات!</strong> حفظت {{ \App\Support\Ar::num($thisWeek, 1) }} صفحة بدل {{ \App\Support\Ar::num($lastWeek, 1) }}.
        @elseif ($thisWeek > 0)
            <strong class="text-green">شاطر!</strong> حفظت {{ \App\Support\Ar::num($thisWeek, 1) }} صفحة الأسبوع ده — كمّل.
        @else
            <strong class="text-green">يلا نبدأ الأسبوع!</strong> كل آية بتحفظها بتكبّر شجرة.
        @endif
        @if ($thirsty) شجرة <strong>{{ $thirsty['name'] }}</strong> عطشانة — راجعها النهارده عشان ترجع خضرا.@endif
    </div>

    <livewire:app.deeds-checklist :child-id="$c->id" mode="kid" :key="'deeds-'.$c->id" />

    @foreach ($tasks as $t)
        @php($pct = $t->repeat_range ? min(100, (int) round($t->done_repeats / $t->repeat_range * 100)) : 0)
        <div class="bg-surface rounded-2xl p-3.5 flex items-center">
            <svg width="44" height="44" viewBox="0 0 36 36" class="ml-3 flex-shrink-0" aria-hidden="true"><circle cx="18" cy="18" r="15" fill="none" stroke="#E3F0E8" stroke-width="5"/><circle cx="18" cy="18" r="15" fill="none" stroke="#1E6B47" stroke-width="5" stroke-dasharray="{{ round(94.2 * $pct / 100, 1) }} 94.2" transform="rotate(-90 18 18)"/></svg>
            <div class="flex-1"><div class="font-bold">ورد استماع: {{ app(\App\Services\Quran\QuranRepo::class)->name($t->surah_no) }} {{ ar($t->ayah_from) }}–{{ ar($t->ayah_to) }}</div><div class="text-xs text-muted">{{ ar($t->done_repeats) }} من {{ ar($t->repeat_range) }} مرات</div></div>
            <button type="button" class="min-h-[48px] px-3 rounded-btn bg-green text-white font-bold text-sm"
                    x-on:click="$dispatch('khota-play', { surah: {{ $t->surah_no }}, from: {{ $t->ayah_from }}, to: {{ $t->ayah_to }}, task: {{ $t->id }}, reciter: @js($t->reciter?->slug), preset: { each: {{ $t->repeat_each }}, range: {{ $t->repeat_range }}, pause: 1 } })">▶ اسمع</button>
        </div>
    @endforeach

    <div class="grid grid-cols-3 gap-2.5">
        @forelse ($trees as $t)
            @php($s = $t['s'])
            @php($growing = $s < 0.2)
            @php($leaf = $s >= 0.75 ? '#2E8B57' : ($s >= 0.5 ? '#9BBF5A' : '#C9A85C'))
            @php($r = $growing ? 9 : 12 + (int) round($s * 8))
            <div class="rounded-2xl pt-2.5 px-1.5 pb-2 flex flex-col items-center {{ $s < 0.5 && ! $growing ? 'bg-gold-soft' : 'bg-surface' }}">
                <svg width="72" height="80" viewBox="0 0 72 80" aria-hidden="true">
                    <rect x="33" y="44" width="6" height="30" rx="3" fill="#8B5E3C"/>
                    <circle cx="36" cy="{{ 34 - (int) round($s * 6) }}" r="{{ $r }}" fill="{{ $leaf }}"/>
                    <circle cx="24" cy="{{ 42 - (int) round($s * 4) }}" r="{{ (int) round($r * 0.65) }}" fill="{{ $leaf }}"/>
                    <circle cx="48" cy="{{ 42 - (int) round($s * 4) }}" r="{{ (int) round($r * 0.65) }}" fill="{{ $leaf }}"/>
                    <ellipse cx="36" cy="76" rx="22" ry="4" fill="#C9DCC0"/>
                </svg>
                <span class="text-[15px] font-bold">{{ $t['name'] }}</span>
                <span class="text-[11px] {{ $s < 0.5 && ! $growing ? 'text-gold-ink' : 'text-garden-ink' }}">{{ $growing ? 'لسه بتتزرع' : ($s >= 0.75 ? 'شجرة قوية' : ($s >= 0.5 ? 'محتاجة مية' : 'عطشانة!')) }}</span>
            </div>
        @empty
            <div class="col-span-3 bg-surface rounded-2xl p-4 text-sm text-center">أول سورة تحفظها هتبقى أول شجرة في بستانك</div>
        @endforelse
    </div>

    <div class="flex flex-col">
        <a href="{{ route('kid.medals') }}" class="text-[15px] font-bold mb-2 min-h-[44px] flex items-center text-accent">أوسمتك ← كل الأوسمة 🏅</a>
        <div class="grid grid-cols-3 gap-2.5">
            @foreach ($badges as $b)
                @php($on = isset($earned[$b->id]))
                <div class="rounded-card p-2.5 flex flex-col items-center {{ $on ? 'bg-surface' : 'bg-track' }}">
                    @if (! $on)<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#8C948F" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                    @elseif ($b->icon === 'flame')<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#1E6B47" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2c3 4 5 7 5 10a5 5 0 0 1-10 0c0-3 2-6 5-10z"/></svg>
                    @else<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#B7862B" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="9" r="6"/><path d="M9 14l-2 7 5-3 5 3-2-7"/></svg>@endif
                    <span class="text-xs font-bold text-center mt-1 {{ $on ? '' : 'text-muted' }}">{{ $b->name_ar }}</span>
                </div>
            @endforeach
        </div>
    </div>
</div>
