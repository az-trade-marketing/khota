{{-- UPDATE-07 W4 «قسّم السورة» — board docs/inbox/update-07-ref/design/Split.png --}}
<div class="space-y-3 pb-28 max-w-xl mx-auto">
    <div class="flex items-center">
        <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('app.plan', $child) }}" class="w-12 h-12 ml-3 flex items-center justify-center rounded-[14px] bg-surface border border-line text-xl" aria-label="رجوع">›</a>
        <div>
            <h1 class="text-[22px] font-bold leading-7">قسّم سورة {{ $name }}</h1>
            <p class="text-sm text-muted">{{ $first }} · {{ ar($count) }} آية{{ $memorised ? ' · حافظ منها '.ar($memorised) : '' }}</p>
        </div>
    </div>

    @unless ($cutMode)
        <section class="bg-surface rounded-card border border-line p-4" aria-labelledby="sp-n">
            <h2 id="sp-n" class="font-bold text-[17px] mb-2"><span class="text-accent">١.</span> يحفظ كام آية في اليوم؟</h2>
            <div class="flex items-center justify-between">
                <button type="button" wire:click="step(-1)" class="w-16 h-14 rounded-[18px] border-2 border-deep text-deep text-3xl font-bold" aria-label="أقل">−</button>
                <div class="text-center"><div class="text-[44px] font-bold text-green leading-[1]" aria-live="polite">{{ ar($n) }}</div><div class="text-sm text-muted">{{ $n > 10 ? 'آية' : 'آيات' }} في اليوم</div></div>
                <button type="button" wire:click="step(1)" class="w-16 h-14 rounded-[18px] bg-deep text-on-deep text-3xl font-bold" aria-label="أكتر">+</button>
            </div>
            <div class="grid grid-cols-3 gap-2 mt-3" role="radiogroup" aria-labelledby="sp-n">
                @foreach (\App\Livewire\App\SplitSimple::PRESETS as $k => $l)
                    <button type="button" role="radio" aria-checked="{{ $n === $k ? 'true' : 'false' }}" wire:click="$set('n', {{ $k }})"
                            class="min-h-[52px] rounded-[16px] border-2 font-bold {{ $n === $k ? 'border-green bg-mint' : 'border-line bg-surface' }}">{{ $l }} {{ ar($k) }}</button>
                @endforeach
            </div>
            <p class="text-[13px] text-muted mt-2">الآية الطويلة بتتحسب لوحدها.</p>
        </section>
    @endunless

    <section class="bg-surface rounded-card border border-line p-4" aria-labelledby="sp-prev">
        <div class="flex items-baseline justify-between mb-2">
            <h2 id="sp-prev" class="font-bold text-[17px]"><span class="text-accent">{{ $cutMode ? '' : '٢.' }}</span> ده التقسيم — {{ ar($days) }} {{ $days > 2 && $days < 11 ? 'أيام' : 'يوم' }}</h2>
            @if ($end)<span class="text-[12px] text-muted">يخلص {{ $end }}</span>@endif
        </div>
        @php($shown = 0)
        <ol class="space-y-2">
            @foreach ($rows as $r)
                @if ($r['kept'])
                    <li class="flex items-center min-h-[52px] rounded-[16px] bg-paper px-3 opacity-80">
                        <span class="w-8 h-8 ml-3 rounded-full bg-green text-white flex items-center justify-center text-sm" aria-hidden="true">✓</span>
                        <span class="flex-1 font-bold">آية {{ ar($r['from']) }}{{ $r['to'] !== $r['from'] ? ' – '.ar($r['to']) : '' }}</span>
                        <span class="text-[12px] text-green">{{ $r['status'] === 'memorised' ? 'محفوظ' : 'بيتحفظ' }} · مش هيتغير</span>
                    </li>
                @elseif ($shown < 6 || $loop->last)
                    @if ($shown === 6 && $loop->last)<li class="text-center text-sm text-muted">…</li>@endif
                    @php($shown++)
                    @php($isToday = $todayFrom !== null && $r['from'] === $todayFrom)
                    <li class="flex items-center min-h-[56px] rounded-[16px] border-2 px-3 {{ $isToday ? 'border-gold bg-gold-soft bg-opacity-40' : 'border-line' }}">
                        <span class="w-8 h-8 ml-3 rounded-full flex items-center justify-center text-sm font-bold {{ $isToday ? 'bg-gold text-on-gold' : 'bg-paper' }}">{{ ar($r['day']) }}</span>
                        <span class="flex-1 font-bold">آية {{ ar($r['from']) }}{{ $r['to'] !== $r['from'] ? ' – '.ar($r['to']) : '' }}@if ($r['part'] ?? false) <span class="text-xs font-normal text-muted">(كلمة {{ ar($r['wf']) }}–{{ ar($r['wt']) }})</span>@endif
                            @if ($isToday)<span class="text-[12px] font-bold text-gold-ink mr-1">· النهارده</span>@endif</span>
                        <span class="text-[12px] text-muted">{{ ($r['part'] ?? false) ? 'جزء من آية' : ar($r['ayat']).' '.($r['ayat'] > 2 && $r['ayat'] < 11 ? 'آيات' : 'آية').(($r['long'] ?? false) ? ' طويلة' : '') }}</span>
                    </li>
                @endif
            @endforeach
        </ol>
        @if (! $days)<p class="text-sm text-green font-bold mt-2">السورة دي محفوظة كلها ✓</p>@endif

        @if ($cutMode)
            <div class="mt-3 border-t border-line pt-3">
                <p class="text-sm text-muted mb-2">دوس على ✂ بين آيتين عشان تبدأ يوم جديد (أو تشيله). الجزء المحفوظ مقفول.</p>
                <div class="font-quran text-quran text-[22px] leading-[2.3] text-justify khota-flow" dir="rtl">
                    @foreach ($ayat as $a)
                        @php($ln = isset($locked[$a->ayah_no]))
                        @if ($a->ayah_no > 1 && ! $ln && ! isset($locked[$a->ayah_no - 1]))
                            <button type="button" wire:click="toggleCut({{ $a->ayah_no }})" aria-pressed="{{ in_array($a->ayah_no, $cuts, true) ? 'true' : 'false' }}" aria-label="قص قبل آية {{ $a->ayah_no }}"
                                    class="inline-flex align-middle items-center justify-center w-9 h-9 mx-0.5 rounded-full font-sans text-base {{ in_array($a->ayah_no, $cuts, true) ? 'bg-gold text-on-gold' : 'border border-dashed border-pill-line text-muted' }}">✂</button>
                        @endif
                        <span class="{{ $ln ? 'opacity-50' : '' }}">{{ preg_replace('/ (?=[\x{06D6}-\x{06DC}\x{06E9}]+(?: |$))/u', "\u{202F}", $a->text_uthmani) }}<span class="text-ornament">&nbsp;۝{{ ar($a->ayah_no) }}</span></span>
                    @endforeach
                </div>
                <a href="{{ route('app.split', [$child, $surah]) }}" class="block mt-2 text-sm font-bold text-accent">قسّم آية طويلة بالكلمات ←</a>
                <button type="button" wire:click="$set('cutMode', false)" class="block mt-1 min-h-[44px] text-sm text-muted">رجوع للتقسيم التلقائي</button>
            </div>
        @else
            <button type="button" wire:click="openCuts" class="mt-3 w-full min-h-[48px] rounded-[16px] border-2 border-dashed border-pill-line font-bold flex items-center justify-center">
                <span class="ml-2" aria-hidden="true">✂</span> عايز تقص بإيدك؟ قسّم من المصحف</button>
        @endif
    </section>

    <div class="fixed bottom-20 inset-x-0 px-4 z-20 sm:static sm:px-0">
        <button type="button" wire:click="save" wire:loading.attr="disabled" class="w-full max-w-xl mx-auto block min-h-[56px] rounded-[18px] bg-deep text-on-deep font-bold text-[19px] shadow-lg">تمام، احفظ التقسيم</button>
    </div>
</div>
