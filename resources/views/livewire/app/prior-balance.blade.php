<div class="space-y-3 pb-24">
    @php($first = explode(' ', $child->name)[0])
    @if ($onboarding)
        <ol class="flex space-x-1.5 text-[11px] font-bold text-muted" aria-label="الخطوات">
            @foreach (['بيانات الطفل', 'حافظ إيه قبل كده؟', 'حدد هدف'] as $i => $l)
                <li class="flex-1 rounded-full text-center py-1 {{ $i === 1 ? 'bg-deep text-on-deep' : 'bg-paper' }}">{{ ar($i + 1) }}. {{ $l }}</li>
            @endforeach
        </ol>
    @endif
    <div>
        <h1 class="text-xl font-bold">{{ $first }} حافظ إيه قبل كده؟</h1>
        <p class="text-sm text-muted leading-6 mt-1">اختار اللي حافظه فعلًا وحدد مستواه — الخطة هتكمّل من بعده. الرصيد السابق مش بيتحسب في إنجاز الشهر، بس بيدخل في المراجعة.</p>
    </div>

    <div class="bg-surface rounded-card border border-line p-3 space-y-2">
        <div class="text-sm font-bold">المستوى للاختيارات الجديدة</div>
        <div class="flex flex-wrap -m-1">
            @foreach ($levels as $k => [$l])
                <x-pill class="m-1" :on="$level === $k" wire:click="setLevel('{{ $k }}')">{{ $l }}</x-pill>
            @endforeach
        </div>
    </div>

    <div class="bg-surface rounded-card border border-line p-3 space-y-2">
        <div class="text-sm font-bold">اختيار سريع</div>
        <div class="grid grid-cols-3 gap-2">
            @foreach ($quick as $k => [$l, $j])
                <button type="button" wire:click="toggleJuz({{ $j }})" aria-pressed="{{ $juz[$j] ? 'true' : 'false' }}"
                    class="min-h-[48px] rounded-btn text-sm font-bold border-[1.5px] {{ $juz[$j] ? 'bg-deep border-deep text-on-deep' : 'bg-surface border-pill-line' }}">{{ $l }}</button>
            @endforeach
        </div>
        <details class="pt-1">
            <summary class="text-sm font-bold text-accent min-h-[44px] flex items-center cursor-pointer">بالأجزاء (١–٣٠)</summary>
            <div class="grid grid-cols-6 gap-1.5 pt-1">
                @foreach ($juz as $j => $on)
                    <button type="button" wire:click="toggleJuz({{ $j }})" aria-pressed="{{ $on ? 'true' : 'false' }}" aria-label="الجزء {{ ar($j) }}"
                        class="min-h-[44px] rounded-tile text-sm font-bold {{ $on ? 'bg-green text-white' : 'bg-paper' }}">{{ ar($j) }}</button>
                @endforeach
            </div>
        </details>
    </div>

    @php($chip = ['strong' => 'bg-green text-white border-green', 'review' => 'bg-gold text-on-gold border-gold', 'weak' => 'bg-red text-white border-red'])
    @if ($rows)
        <div class="bg-surface rounded-card border border-line p-3 space-y-2">
            <div class="flex items-center justify-between">
                <span class="text-sm font-bold">اللي اخترته ({{ ar(count($rows)) }} سورة)</span>
                <span class="text-[11px] text-muted">اضغط المستوى عشان تغيّره</span>
            </div>
            <div class="flex flex-wrap items-center -m-1 text-xs">
                <span class="m-1 text-muted font-bold">الكل:</span>
                @foreach ($levels as $k => [$l])
                    <button type="button" wire:click="levelAll('{{ $k }}')" class="m-1 min-h-[40px] px-3 rounded-full font-bold border {{ $chip[$k] }}">{{ $l }}</button>
                @endforeach
            </div>
            <ul class="divide-y divide-line">
                @foreach ($rows as $r)
                    @php($p = $r['pick'])
                    <li wire:key="pb-{{ $r['no'] }}" class="py-1.5">
                        <div class="flex items-center space-x-2">
                            <button type="button" wire:click="toggleSurah({{ $r['no'] }})" aria-pressed="true" aria-label="شيل {{ $r['name'] }}"
                                class="w-8 h-8 flex-shrink-0 rounded-md bg-green text-white font-bold flex items-center justify-center">✓</button>
                            <span class="flex-1 min-w-0 leading-5">
                                <span class="font-bold">{{ $r['name'] }}</span>
                                @if ($p['from'] > 1 || $p['to'] < $r['n'])
                                    <span class="block text-xs text-accent font-bold">آية {{ ar($p['from']) }}–{{ ar($p['to']) }} من {{ ar($r['n']) }}</span>
                                @endif
                            </span>
                            @if ($r['n'] > 7)
                                <button type="button" wire:click="$set('open', {{ $open === $r['no'] ? 'null' : $r['no'] }})" class="text-xs font-bold text-accent min-h-[40px] px-1">جزء منها</button>
                            @endif
                            <button type="button" wire:click="cycleLevel({{ $r['no'] }})" aria-label="المستوى: {{ $levels[$p['level']][0] }} — اضغط للتغيير"
                                class="min-h-[40px] w-[104px] flex-shrink-0 rounded-full text-xs font-bold border {{ $chip[$p['level']] }}">{{ $levels[$p['level']][0] }}</button>
                        </div>
                        @if ($open === $r['no'])
                            <div class="flex items-end space-x-2 mt-2 mr-10" x-data="{ f: '{{ $p['from'] }}', t: '{{ $p['to'] }}' }">
                                <label class="flex-1 text-xs font-bold">من آية<input x-model="f" inputmode="numeric" dir="ltr" class="w-full min-h-[44px] rounded-btn border border-pill-line px-2 mt-1"></label>
                                <label class="flex-1 text-xs font-bold">لحد آية<input x-model="t" inputmode="numeric" dir="ltr" class="w-full min-h-[44px] rounded-btn border border-pill-line px-2 mt-1"></label>
                                <button type="button" x-on:click="$wire.setRange({{ $r['no'] }}, f, t)" class="min-h-[44px] px-3 rounded-btn bg-deep text-on-deep text-sm font-bold">تمام</button>
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bg-surface rounded-card border border-line p-3 space-y-2">
        <label for="pb-q" class="text-sm font-bold">ضيف سورة تانية</label>
        <input id="pb-q" type="search" wire:model.live.debounce.300ms="q" placeholder="دوّر باسم السورة…" autocomplete="off"
               class="w-full min-h-[44px] rounded-btn border border-pill-line bg-surface px-3 focus:border-accent focus:outline-none">
        @if ($more)
            <ul class="divide-y divide-line">
                @foreach ($more as $r)
                    <li wire:key="pbm-{{ $r['no'] }}">
                        <button type="button" wire:click="toggleSurah({{ $r['no'] }})" class="w-full flex items-center space-x-2 min-h-[44px] text-right">
                            <span class="w-8 h-8 flex-shrink-0 rounded-md border-[1.5px] border-pill-line flex items-center justify-center text-accent font-bold">+</span>
                            <span class="flex-1"><span class="font-bold">{{ $r['name'] }}</span> <span class="text-xs text-muted">· {{ ar($r['n']) }} آية</span></span>
                        </button>
                    </li>
                @endforeach
            </ul>
        @elseif ($q !== '')
            <div class="text-sm text-muted">مفيش سورة بالاسم ده.</div>
        @endif
        @if ($q === '')
            <button type="button" wire:click="$toggle('showAll')" class="text-sm font-bold text-accent min-h-[44px]">{{ $showAll ? 'خبّي باقي السور' : 'اعرض كل السور' }}</button>
        @endif
    </div>

    @if ($test && ! $onboarding)
        <a href="{{ route('app.tasmee', ['child' => $child, 'surah' => $test->surah_no, 'from' => $test->ayah_from, 'to' => $test->ayah_to, 'kind' => 'test']) }}"
           class="block bg-mint text-accent rounded-card p-3 text-sm font-bold leading-6">اختبار تحديد مستوى: سمّع لـ{{ $first }} {{ app(\App\Services\Quran\QuranRepo::class)->name($test->surah_no) }} {{ ar($test->ayah_from) }}–{{ ar($test->ayah_to) }} — الدرجة الحقيقية هتعدّل المستوى ←</a>
    @endif

    <div class="fixed bottom-[64px] inset-x-0 z-20 px-3 pb-2 max-w-lg mx-auto">
        <button type="button" wire:click="save" wire:loading.attr="disabled" class="w-full min-h-[52px] rounded-btn bg-deep text-on-deep font-bold shadow-lg disabled:opacity-60">
            @if ($picks) احفظ ({{ ar(count($picks)) }} سورة · {{ ar($ayatTotal) }} آية) @else {{ $onboarding ? 'مش حافظ حاجة لسه — كمّل' : 'احفظ' }} @endif
        </button>
    </div>
</div>
