@php
    $sl = ['on_track' => ['ماشي في معاده', 'bg-mint text-accent'], 'at_risk' => ['محتاج يسرّع شوية', 'bg-gold-soft text-gold-ink'], 'behind' => ['متأخر', 'bg-red-soft text-red'], 'done' => ['خلص الهدف', 'bg-mint text-accent']];
    $range = fn ($it) => ($it['from'] === $it['to'] && ($it['wf'] ?? 1) > 1 ? 'آية '.ar($it['from']).' (كلمة '.ar($it['wf']).'–'.ar($it['wt']).')' : ($it['from'] === $it['to'] ? 'آية '.ar($it['from']) : 'الآيات '.ar($it['from']).'–'.ar($it['to'])));
@endphp
<div class="space-y-3.5">
    <div class="flex justify-between items-baseline"><h1 class="m-0 text-xl font-bold">الهدف وخطة اليوم</h1><span class="text-[13px] text-muted">{{ \App\Support\Ar::date(now(), true) }}</span></div>

    {{-- goal card --}}
    <div class="bg-deep text-on-deep rounded-2xl p-4 space-y-2">
        @if ($goal)
            <div class="flex items-center justify-between">
                <div><div class="text-xs text-head-sub">الهدف</div><div class="text-lg font-bold">{{ $goal->title }}</div></div>
                @php($st = $sl[$f['status'] ?? ''] ?? ['لسه بدري نتوقع', 'bg-surface bg-opacity-10 text-on-deep'])
                <span class="text-xs font-bold rounded-full px-2.5 py-1 {{ $st[1] }}">{{ $st[0] }}</span>
            </div>
            @php($done = $f['total'] ? (int) round(($f['total'] - $f['remaining']) / $f['total'] * 100) : 0)
            <div class="h-2 bg-surface bg-opacity-20 rounded overflow-hidden"><div class="h-2 bg-gold" style="width: {{ $done }}%"></div></div>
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
        @can('setGoal', $child)<button type="button" x-on:click="Livewire.dispatch('open-goal', { child: {{ $child->id }} })" class="min-h-[48px] px-4 rounded-btn bg-gold text-on-gold text-[15px] font-bold">{{ $goal && $goal->status === 'active' ? 'عدّل الهدف' : 'حدد هدف' }}</button>@endcan
    </div>

    {{-- UPDATE-01 W12: today's plan = a 3-step checklist --}}
    @php($blocks = [['new', 'احفظ الجديد', 'new', 2.0], ['near', 'راجع اللي حفظته قريب', 'near_review', 0.6], ['far', 'راجع القديم', 'far_review', 0.6]])
    @php($applicable = collect($blocks)->filter(fn ($b) => $b[0] === 'new' ? (bool) $plan['new'] : count($plan[$b[0]]) > 0))
    @php($doneN = $applicable->filter(fn ($b) => $doneKinds[$b[2]] ?? false)->count())
    @php($tot = max(1, $applicable->count()))
    <div class="flex items-center bg-surface rounded-card p-3.5">
        <svg width="54" height="54" viewBox="0 0 36 36" class="ml-3 flex-shrink-0" aria-hidden="true"><circle cx="18" cy="18" r="15" fill="none" stroke="rgb(var(--c-mint))" stroke-width="5"/><circle cx="18" cy="18" r="15" fill="none" stroke="rgb(var(--c-green))" stroke-width="5" stroke-dasharray="{{ round(94.2 * $doneN / $tot, 1) }} 94.2" transform="rotate(-90 18 18)"/></svg>
        <div class="flex-1"><div class="text-[17px] font-bold">خطة النهارده</div><div class="text-[15px] text-muted">خلصت {{ ar($doneN) }} من {{ ar($applicable->count()) }}</div></div>
        <a href="{{ route('help', ['screen' => 'plan']) }}" class="w-11 h-11 rounded-full border border-pill-line flex items-center justify-center text-lg font-bold text-accent" aria-label="إزاي أستخدم الشاشة دي">؟</a>
    </div>
    @foreach ($blocks as $bi => [$k, $label, $kind, $mpa])
        @php($items = $k === 'new' ? ($plan['new'] ? [$plan['new']] : []) : $plan[$k])
        @php($isDone = $doneKinds[$kind] ?? false)
        <div class="rounded-card p-4 space-y-2.5 border-2 {{ $isDone ? 'bg-mint border-green' : 'bg-surface border-line' }}">
            <div class="flex items-center">
                <span class="w-9 h-9 rounded-full flex items-center justify-center font-bold ml-3 flex-shrink-0 {{ $isDone ? 'bg-green text-white' : 'bg-paper text-ink' }}">{{ $isDone ? '✓' : ar($bi + 1) }}</span>
                <strong class="text-[18px] flex-1">{{ $label }}</strong>
            </div>
            @forelse ($items as $ii => $it)
                @php($n = $it['to'] - $it['from'] + 1)
                <div class="{{ $ii ? 'border-t border-line pt-2.5' : '' }}">
                    <div class="text-[16px] leading-7">سورة <b>{{ $it['name'] }}</b> {{ $range($it) }} — حوالي {{ ar(max(2, (int) round($n * $mpa))) }} دقايق
                        @if (isset($it['s']) && $it['s'] !== null)<span class="text-sm text-muted">· ثبات الحفظ {{ ar((int) round($it['s'] * 100)) }}٪</span>@endif</div>
                    <div class="flex mt-2">
                        @if ($canTeach)
                            <a href="{{ route('app.tasmee', [$child, 'surah' => $it['surah'], 'from' => $it['from'], 'to' => $it['to'], 'kind' => $kind]) }}"
                               class="flex-1 min-h-[48px] flex items-center justify-center rounded-btn bg-deep text-on-deep text-[16px] font-bold">سمّع</a>
                        @endif
                        @if (\App\Services\Audio\Audio::available())
                            <button type="button" class="{{ $canTeach ? 'mr-2 px-4' : 'flex-1' }} min-h-[48px] rounded-btn border-[1.5px] border-accent text-accent text-[16px] font-bold"
                                    x-on:click="$dispatch('khota-play', { surah: {{ $it['surah'] }}, from: {{ $it['from'] }}, to: {{ $it['to'] }}, child: {{ $child->id }}, preset: { each: {{ $k === 'new' ? 5 : 1 }}, pause: {{ $k === 'new' ? 1 : 0 }} } })">اسمع</button>
                        @endif
                        <a href="{{ route('app.mushaf', [$child, 'surah' => $it['surah'], 'ayah' => $it['from']]) }}" class="mr-2 min-h-[48px] px-3 flex items-center rounded-btn border border-pill-line text-[15px]" aria-label="افتح في المصحف">المصحف</a>
                    </div>
                </div>
            @empty
                <div class="text-[15px] text-muted">{{ $k === 'new' ? 'خلص الحفظ في الاتجاه ده — حدد هدف جديد.' : 'مفيش حاجة هنا النهارده.' }}</div>
            @endforelse
        </div>
    @endforeach
 <livewire:app.listening-tasks :child="$child" :key="'lt-'.$child->id" />
    <button type="button" wire:click="refreshPlan" class="text-sm text-accent font-bold min-h-[44px]">تحديث الخطة</button>
    <div class="text-xs text-muted">الاتجاه: {{ $plan['direction'] === 'forward' ? 'من الفاتحة للأمام' : 'من الناس للبقرة' }} · الخطة بتتحسب كل يوم الساعة ٣ الفجر.</div>

</div>
