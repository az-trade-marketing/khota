@php
    $sl = ['on_track' => ['ماشي في معاده', 'bg-mint text-deep'], 'at_risk' => ['محتاج يسرّع شوية', 'bg-gold-soft text-gold-ink'], 'behind' => ['متأخر', 'bg-red-soft text-red'], 'done' => ['خلص الهدف 🎉', 'bg-mint text-deep']];
    $range = fn ($it) => ($it['from'] === $it['to'] && ($it['wf'] ?? 1) > 1 ? 'آية '.ar($it['from']).' (كلمة '.ar($it['wf']).'–'.ar($it['wt']).')' : ($it['from'] === $it['to'] ? 'آية '.ar($it['from']) : 'الآيات '.ar($it['from']).'–'.ar($it['to'])));
@endphp
<div class="space-y-3.5">
    <div class="flex justify-between items-baseline"><h1 class="m-0 text-xl font-bold">الهدف وخطة اليوم</h1><span class="text-[13px] text-muted">{{ \App\Support\Ar::date(now(), true) }}</span></div>

    {{-- goal card --}}
    <div class="bg-deep text-paper rounded-2xl p-4 space-y-2">
        @if ($goal)
            <div class="flex items-center justify-between">
                <div><div class="text-xs text-head-sub">الهدف</div><div class="text-lg font-bold">{{ $goal->title }}</div></div>
                @php($st = $sl[$f['status'] ?? ''] ?? ['لسه بدري نتوقع', 'bg-white bg-opacity-10 text-paper'])
                <span class="text-xs font-bold rounded-full px-2.5 py-1 {{ $st[1] }}">{{ $st[0] }}</span>
            </div>
            @php($done = $f['total'] ? (int) round(($f['total'] - $f['remaining']) / $f['total'] * 100) : 0)
            <div class="h-2 bg-white bg-opacity-20 rounded overflow-hidden"><div class="h-2 bg-gold" style="width: {{ $done }}%"></div></div>
            <div class="grid grid-cols-3 gap-2 text-center text-xs">
                <div><div class="text-lg font-bold">{{ ar($f['remaining']) }}</div><div class="text-head-sub">آية باقية</div></div>
                <div><div class="text-lg font-bold">{{ ar($f['daily_pace']) }}</div><div class="text-head-sub">آية في اليوم (≈ {{ \App\Support\Ar::num($f['pages_per_day']) }} صفحة)</div></div>
                <div><div class="text-lg font-bold">{{ \App\Support\Ar::date($goal->due_date) }}</div><div class="text-head-sub">الميعاد</div></div>
            </div>
            <div class="text-[13px] text-head-sub leading-6">
                @if ($f['actual_pace'] === null) لسه بدري نتوقع — محتاجين أسبوع تسميع على الأقل.
                @elseif ($f['forecast_date']) بالسرعة الحالية ({{ \App\Support\Ar::num($f['actual_pace'], 1) }} آية في اليوم) هيخلص يوم {{ \App\Support\Ar::date(\Illuminate\Support\Carbon::parse($f['forecast_date'])) }}.
                @else بالسرعة الحالية مش هيلحق — محتاج يحفظ جديد كل يوم. @endif
            </div>
        @else
            <div class="text-sm">لسه مفيش هدف لـ{{ $child->name }}.</div>
        @endif
        @if ($canTeach)<button type="button" wire:click="newGoal" class="min-h-[40px] px-3 rounded-btn bg-white bg-opacity-10 text-sm font-bold">{{ $goal ? 'غيّر الهدف' : '+ حدد هدف' }}</button>@endif
    </div>

    {{-- plan blocks --}}
    @foreach ([['new', 'حفظ جديد', 'bg-green'], ['near', 'ربط (مراجعة قريبة)', 'bg-gold'], ['far', 'مراجعة بعيدة — الأضعف', 'bg-red']] as [$k, $label, $sw])
        <div class="bg-white rounded-card p-3.5 space-y-2">
            <div class="flex items-center"><span class="w-3 h-3 rounded-[3px] ml-2 {{ $sw }}"></span><strong class="text-[15px] flex-1">{{ $label }}</strong>
                @if ($k === 'new' && $plan['new'])<span class="text-xs text-muted">{{ ar($plan['new']['ayat']) }} آية · {{ ar($plan['new']['pages']) }} صفحة</span>@endif</div>
            @php($items = $k === 'new' ? ($plan['new'] ? [$plan['new']] : []) : $plan[$k])
            @forelse ($items as $it)
                <div class="flex items-center border border-line rounded-tile p-2">
                    <a href="{{ route('app.mushaf', [$child, 'surah' => $it['surah']]) }}" class="flex-1 min-w-0">
                        <div class="font-bold">سورة {{ $it['name'] }}</div>
                        <div class="text-xs text-muted">{{ $range($it) }}@if (isset($it['s']) && $it['s'] !== null) · قوة {{ ar((int) round($it['s'] * 100)) }}٪@endif</div>
                    </a>
                    @if ($k === 'new' && \App\Services\Audio\Audio::available())
                        <button type="button" class="min-h-[40px] px-2 rounded-btn border border-deep text-deep text-xs font-bold mr-2"
                                x-on:click="$dispatch('khota-play', { surah: {{ $it['surah'] }}, from: {{ $it['from'] }}, to: {{ $it['to'] }}, child: {{ $child->id }}, preset: { each: 5, pause: 1 } })">اسمع وردّد</button>
                    @endif
                    @if ($canTeach)
                        <a href="{{ route('app.tasmee', [$child, 'surah' => $it['surah'], 'from' => $it['from'], 'to' => $it['to'], 'kind' => ['new' => 'new', 'near' => 'near_review', 'far' => 'far_review'][$k]]) }}"
                           class="min-h-[40px] px-3 flex items-center rounded-btn bg-deep text-paper text-sm font-bold mr-2">سمّع</a>
                    @endif
                </div>
            @empty
                <div class="text-sm text-muted">{{ $k === 'new' ? 'خلص الحفظ في الاتجاه ده 🎉' : 'مفيش النهارده.' }}</div>
            @endforelse
        </div>
    @endforeach
 <livewire:app.listening-tasks :child="$child" :key="'lt-'.$child->id" />
    <button type="button" wire:click="refreshPlan" class="text-sm text-deep font-bold min-h-[44px]">تحديث الخطة</button>
    <div class="text-xs text-muted">الاتجاه: {{ $plan['direction'] === 'forward' ? 'من الفاتحة للأمام' : 'من الناس للبقرة' }} · الخطة بتتحسب كل يوم الساعة ٣ الفجر.</div>

    <x-modal show="showGoal" title="هدف جديد">
        <form wire:submit="saveGoal" class="space-y-3">
            <div class="flex flex-wrap -m-[3px]">
                @foreach (['juz' => 'جزء', 'surah_range' => 'سور', 'whole_quran' => 'القرآن كله'] as $k => $l)
                    <x-pill class="m-[3px]" :on="($g['target_type'] ?? '') === $k" wire:click="$set('g.target_type', '{{ $k }}')">{{ $l }}</x-pill>
                @endforeach
            </div>
            @if (($g['target_type'] ?? '') === 'juz')
                <select wire:model="g.juz" class="w-full min-h-[44px] rounded-btn border border-pill-line bg-white px-3" aria-label="الجزء">@for ($j = 1; $j <= 30; $j++)<option value="{{ $j }}">الجزء {{ ar($j) }}</option>@endfor</select>
            @elseif (($g['target_type'] ?? '') === 'surah_range')
                <div class="grid grid-cols-2 gap-2">
                    <select wire:model="g.from_surah" class="min-h-[44px] rounded-btn border border-pill-line bg-white px-2" aria-label="من سورة">@foreach ($surahs as $n => $s)<option value="{{ $n }}">{{ ar($n) }} {{ $s }}</option>@endforeach</select>
                    <select wire:model="g.to_surah" class="min-h-[44px] rounded-btn border border-pill-line bg-white px-2" aria-label="لسورة">@foreach ($surahs as $n => $s)<option value="{{ $n }}">{{ ar($n) }} {{ $s }}</option>@endforeach</select>
                </div>
            @endif
            <x-input type="date" label="لحد إمتى" model="g.due_date" />
            <x-input label="اسم الهدف (اختياري)" model="g.title" />
            <x-btn type="submit" class="w-full">حفظ الهدف</x-btn>
        </form>
    </x-modal>
</div>
