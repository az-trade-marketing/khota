{{-- UPDATE-07 W5 — board Medals.dc.html: medal cards (earned / locked + progress), then the learner's certificates --}}
<div class="space-y-4 max-w-4xl mx-auto">
    <div>
        <h1 class="text-[24px] font-bold">أوسمة {{ $first }}</h1>
        <p class="text-sm text-muted">بتظهر في «طاعاتي» وصفحة {{ $first }}، ومع كل وسام شهادة ممكن تتطبع</p>
    </div>
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        @foreach ($medals as $m)
            @php($t = config('medals.tiers')[$m['tier']])
            <div class="bg-surface rounded-card border {{ $m['earned'] ? 'border-line' : 'border-dashed border-pill-line' }} p-3 flex flex-col items-center text-center">
                <x-medal :m="$m" :size="104" :locked="! $m['earned']" />
                <div class="font-bold text-[17px] mt-1">{{ $m['name'] }}</div>
                <div class="text-[13px] text-muted leading-5 min-h-[40px]">{{ $m['desc'] }}</div>
                @if ($m['earned'])
                    <span class="mt-1 px-3 py-0.5 rounded-full text-[12px] font-bold" style="background: {{ $t['chip'][0] }}; color: {{ $t['chip'][1] }}">وسام {{ $t['name'] }} · {{ \App\Support\Ar::date(\Illuminate\Support\Carbon::parse($m['at']), false, false) }}</span>
                @else
                    <div class="w-full mt-1" role="progressbar" aria-valuemin="0" aria-valuemax="{{ $m['target'] }}" aria-valuenow="{{ $m['cur'] }}" aria-label="{{ $m['hint'] }}">
                        <div class="h-2 bg-track rounded-full overflow-hidden"><div class="h-2 bg-gold rounded-full" style="width: {{ $m['target'] ? round(100 * $m['cur'] / $m['target']) : 0 }}%"></div></div>
                        <div class="text-[12px] text-gold-ink mt-1">{{ $m['hint'] }}</div>
                    </div>
                @endif
            </div>
        @endforeach
    </div>

    <section class="bg-surface rounded-card border border-line p-4" aria-labelledby="mc-certs">
        <h2 id="mc-certs" class="font-bold text-[18px] mb-2">شهادات {{ $first }} ({{ ar($certs->count()) }})</h2>
        {{-- medals + juz / khatm first; the (many) surah certificates folded --}}
        @php([$surahCerts, $main] = $certs->partition(fn ($c) => $c->kind === 'surah'))
        @foreach ($main as $c)
            <div class="flex flex-wrap items-center border-t border-line first:border-0 py-2">
                <div class="flex-1 min-w-[180px]">
                    <div class="font-bold">{{ $c->achievement }}</div>
                    <div class="text-[12px] text-muted">{{ \App\Support\Ar::date(\Illuminate\Support\Carbon::parse($c->issued_at), false, false) }} · <span dir="ltr">{{ $c->code }}</span>{{ $c->grade ? ' · '.$c->grade : '' }}</div>
                </div>
                <a href="{{ route('app.certificate.pdf', [$child, $c->id]) }}" target="_blank" rel="noopener" class="m-1 min-h-[44px] px-4 rounded-btn bg-deep text-on-deep font-bold flex items-center">اطبع</a>
                <a href="https://wa.me/?text={{ rawurlencode('🏅 '.$child->name.' — '.$c->achievement."\n".route('certificate.verify', $c->code)) }}" target="_blank" rel="noopener" class="m-1 min-h-[44px] px-4 rounded-btn border border-green text-green font-bold flex items-center">ابعت</a>
            </div>
        @endforeach
        @if ($surahCerts->isNotEmpty())
            <details class="border-t border-line mt-1" @if ($main->isEmpty()) open @endif>
                <summary class="min-h-[48px] flex items-center cursor-pointer font-bold text-accent">شهادات السور ({{ ar($surahCerts->count()) }})</summary>
                @foreach ($surahCerts as $c)
                    <div class="flex flex-wrap items-center border-t border-line first:border-0 py-2">
                <div class="flex-1 min-w-[180px]">
                    <div class="font-bold">{{ $c->achievement }}</div>
                    <div class="text-[12px] text-muted">{{ \App\Support\Ar::date(\Illuminate\Support\Carbon::parse($c->issued_at), false, false) }} · <span dir="ltr">{{ $c->code }}</span>{{ $c->grade ? ' · '.$c->grade : '' }}</div>
                </div>
                <a href="{{ route('app.certificate.pdf', [$child, $c->id]) }}" target="_blank" rel="noopener" class="m-1 min-h-[44px] px-4 rounded-btn bg-deep text-on-deep font-bold flex items-center">اطبع</a>
                <a href="https://wa.me/?text={{ rawurlencode('🏅 '.$child->name.' — '.$c->achievement."\n".route('certificate.verify', $c->code)) }}" target="_blank" rel="noopener" class="m-1 min-h-[44px] px-4 rounded-btn border border-green text-green font-bold flex items-center">ابعت</a>
            </div>
                @endforeach
            </details>
        @endif
        @if ($certs->isEmpty())
            <p class="text-sm text-muted">أول ما {{ $first }} يخلّص سورة كاملة هتطلعله شهادة هنا لوحدها.</p>
        @endif
    </section>
</div>
