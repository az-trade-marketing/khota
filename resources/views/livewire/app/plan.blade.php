@php
    $sl = ['on_track' => ['ماشي في معاده', 'bg-mint text-accent'], 'at_risk' => ['محتاج يسرّع شوية', 'bg-gold-soft text-gold-ink'], 'behind' => ['متأخر', 'bg-red-soft text-red'], 'done' => ['خلص الهدف', 'bg-mint text-accent']];
    $range = fn ($it) => ($it['from'] === $it['to'] && ($it['wf'] ?? 1) > 1 ? 'آية '.ar($it['from']).' (كلمة '.ar($it['wf']).'–'.ar($it['wt']).')' : ($it['from'] === $it['to'] ? 'آية '.ar($it['from']) : 'الآيات '.ar($it['from']).'–'.ar($it['to'])));
@endphp
{{-- UPDATE-03 W7 home (design/Main.png, Tablet.png): plan hero → 3 task cards → goal / stats / quick tiles --}}
@php
    $first = explode(' ', $child->name)[0];
    $blocks = [['new', 'احفظ الجديد', 'new', 2.0, 'M5 12l5 5L20 7', 'bg-mint text-accent'],
        ['near', 'راجع اللي حفظته قريب', 'near_review', 0.6, 'M3 12a9 9 0 1 0 3-6.7M3 4v5h5', 'bg-gold-soft text-gold-ink'],
        ['far', 'راجع القديم', 'far_review', 0.6, 'M5 4h11a3 3 0 0 1 3 3v13H8a3 3 0 0 1-3-3zM5 17a3 3 0 0 1 3-3h11', 'bg-red-soft text-red']];
    $itemsOf = fn ($k) => $k === 'new' ? ($plan['new'] ? [$plan['new']] : []) : $plan[$k];
    $applicable = collect($blocks)->filter(fn ($b) => count($itemsOf($b[0])) > 0)->values();
    $doneN = $applicable->filter(fn ($b) => $doneKinds[$b[2]] ?? false)->count();
    $tot = $applicable->count();
    $next = $applicable->first(fn ($b) => ! ($doneKinds[$b[2]] ?? false));
    $mins = $applicable->filter(fn ($b) => ! ($doneKinds[$b[2]] ?? false))->sum(fn ($b) => collect($itemsOf($b[0]))->sum(fn ($it) => max(2, (int) round(($it['to'] - $it['from'] + 1) * $b[3]))));
    $audioOn = \App\Services\Audio\Audio::available();
    $taskUrl = fn ($b, $it) => route('app.tasmee', [$child, 'surah' => $it['surah'], 'from' => $it['from'], 'to' => $it['to'], 'kind' => $b[2]]);
    $pct = $tot ? $doneN / $tot : 0;
@endphp
@php($pmCfg = ['child' => $child->id, 'day' => today()->toDateString(), 'kinds' => $applicable->pluck(2)->values(), 'done' => (object) $doneKinds,
    'mins' => $applicable->mapWithKeys(fn ($b) => [$b[2] => collect($itemsOf($b[0]))->sum(fn ($it) => max(2, (int) round(($it['to'] - $it['from'] + 1) * $b[3])))])])
{{-- UPDATE-06 W3: plan steps are marked LOCALLY (instant, offline) and uploaded by the outbox --}}
<div class="lg:grid lg:grid-cols-[1.25fr_1fr] lg:gap-6 lg:items-start" x-data="khotaPlanMarks(@js($pmCfg))" wire:ignore.self>
<div class="space-y-3.5">
    <div class="flex items-center justify-between"><h1 class="m-0 text-[20px] font-bold">الرئيسية
        @if ($youTeach)<span class="text-[13px] font-bold rounded-full px-3 py-1 bg-mint text-accent align-middle mr-2">أنت المحفظ</span>@endif</h1><x-help screen="plan" /></div>
    {{-- hero --}}
    <div class="bg-deep text-on-deep rounded-[28px] p-5 sm:p-6 flex items-center">
        <div class="flex-1 min-w-0 ml-4">
            <div class="text-[15px] text-head-sub">خطة {{ $first }} النهارده · {{ \App\Support\Ar::date(now(), true) }}</div>
            <div class="text-[22px] font-bold leading-snug mt-1">
                @if (! $tot) مفيش خطة النهارده — حدد هدف
                @else <span x-text="left().length ? 'فاضل ' + window.khotaDigits(left().length) + ' ' + (left().length === 1 ? 'حاجة' : (left().length === 2 ? 'حاجتين' : 'حاجات')) + '، حوالي ' + window.khotaDigits(mins()) + ' دقيقة' : 'خلصت خطة النهارده ✓'">{{ $next ? 'فاضل '.ar($tot - $doneN).' حاجات' : 'خلصت خطة النهارده ✓' }}</span> @endif
            </div>
            @if ($next && $canTeach)
                @php($ni = $itemsOf($next[0])[0])
                <a href="{{ $taskUrl($next, $ni) }}" class="mt-4 w-full min-h-[60px] rounded-[18px] bg-gold text-on-gold text-[19px] font-bold flex items-center justify-center">كمّل الخطة</a>
            @elseif (! $tot)
                @can('setGoal', $child)<a href="{{ route('app.plan.setup', $child->id) }}" wire:navigate class="flex items-center justify-center text-center mt-4 w-full min-h-[60px] rounded-[18px] bg-gold text-on-gold text-[19px] font-bold">حدد هدف</a>@endcan
            @endif
        </div>
        <div class="relative w-[120px] h-[120px] flex-shrink-0" role="img" aria-label="خلصت {{ $doneN }} من {{ $tot }}" :aria-label="'خلصت ' + doneN() + ' من ' + cfg.kinds.length">
            <svg viewBox="0 0 120 120" class="w-full h-full -rotate-90" aria-hidden="true"><circle cx="60" cy="60" r="50" fill="none" stroke="rgba(255,255,255,.14)" stroke-width="14"/>
                <circle cx="60" cy="60" r="50" fill="none" stroke="#E3A53A" stroke-width="14" stroke-linecap="round" stroke-dasharray="{{ round(314.16 * $pct, 1) }} 314.16" :stroke-dasharray="(cfg.kinds.length ? Math.round(3141.6 * doneN() / cfg.kinds.length) / 10 : 0) + ' 314.16'"/></svg>
            <span class="absolute inset-0 flex items-center justify-center text-[30px] font-bold" dir="ltr" x-text="window.khotaDigits(doneN()) + ' / ' + window.khotaDigits(cfg.kinds.length)">{{ ar($doneN) }} / {{ ar($tot) }}</span>
        </div>
    </div>

    {{-- task cards --}}
    @foreach ($blocks as [$k, $label, $kind, $mpa, $icon, $tile])
        @php($items = $itemsOf($k))
        @continue(! $items)
        @php($isDone = $doneKinds[$kind] ?? false)
        @php($isNext = $next && $next[0] === $k)
        @php($it = $items[0])
        @php($sub = collect($items)->map(fn ($x) => $x['name'].' '.ar($x['from']).($x['to'] !== $x['from'] ? ' – '.ar($x['to']) : ''))->implode(' + '))
        @php($m = collect($items)->sum(fn ($x) => max(2, (int) round(($x['to'] - $x['from'] + 1) * $mpa))))
        <div class="rounded-[24px] p-4 sm:p-5 bg-surface {{ $isNext ? 'border-2 border-gold' : 'border border-line' }}" :class="isDone('{{ $kind }}') ? 'opacity-70' : ''">
            <div class="flex items-center">
                <span class="w-14 h-14 rounded-[18px] flex items-center justify-center flex-shrink-0 ml-4 {{ $isDone ? 'bg-mint text-accent' : $tile }}"><x-icon :d="$isDone ? 'M5 12l5 5L20 7' : $icon" class="w-[30px] h-[30px]" /></span>
                <div class="flex-1 min-w-0">
                    <div class="text-[19px] font-bold">{{ $label }}</div>
                    <div class="text-[15px] text-muted truncate">{{ $sub }} · <span x-text="isDone('{{ $kind }}') ? 'خلص ✓' : @js('حوالي '.ar($m).' دقايق')">{{ $isDone ? 'خلص ✓' : 'حوالي '.ar($m).' دقايق' }}</span></div>
                </div>
                @if (! $isNext && ! $isDone && $canTeach)<a href="{{ $taskUrl([$k, $label, $kind], $it) }}" class="w-12 h-12 flex items-center justify-center text-muted" aria-label="{{ $label }}"><x-icon d="M15 6l-6 6 6 6" class="w-7 h-7" /></a>@endif
            </div>
            {{-- UPDATE-05 W1: done ONLY by the user — the mark (who / when / how) shows on the card --}}
            @php($mk = $marks[$kind]['mark'] ?? null)
            @if ($marks[$kind]['pending'] ?? false)
                {{-- UPDATE-08 W4: the child marked it himself — counts once an adult confirms --}}
                <div class="mt-3 bg-gold-soft rounded-[16px] p-3">
                    <div class="text-[15px] font-bold"><x-icon d="M12 7v5l3 2M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z" class="w-5 h-5 inline-block align-[-4px] ml-1" />{{ $first }} علّمها بنفسه — مستني تأكيدك</div>
                    @if ($canMark)
                        <div class="flex space-x-2 space-x-reverse mt-2">
                            <button type="button" wire:click="confirmMark('{{ $kind }}')" class="flex-1 min-h-[52px] rounded-[14px] bg-green text-white text-[17px] font-bold">أكّد ✓</button>
                            <button type="button" wire:click="undoDone('{{ $kind }}')" class="min-h-[52px] px-4 rounded-[14px] border border-pill-line font-bold">لسه</button>
                        </div>
                    @endif
                </div>
            @elseif ($canMark)
                <div x-show="isDone('{{ $kind }}')" @if (! $isDone) x-cloak @endif class="mt-2 flex items-center text-[13px] text-muted">
                    <span class="flex-1" x-show="!local['{{ $kind }}']">@if ($mk){{ $mk->how === 'tasmee' ? 'اتعلّمت بالتسميع' : 'علّمها' }} {{ $mk->marked_by ? (\App\Models\User::withoutGlobalScopes()->find($mk->marked_by)?->name ? explode(' ', \App\Models\User::withoutGlobalScopes()->find($mk->marked_by)->name)[0] : '') : $first }} {{ \App\Support\Ar::digits(\Illuminate\Support\Carbon::parse($mk->created_at)->timezone('Africa/Cairo')->format('g:i')) }} {{ \Illuminate\Support\Carbon::parse($mk->created_at)->timezone('Africa/Cairo')->format('A') === 'AM' ? 'ص' : 'م' }}@else اتعلّمت ✓@endif</span>
                    <span class="flex-1" x-show="local['{{ $kind }}']" x-cloak>علّمتها دلوقتي ✓</span>
                    <button type="button" class="min-h-[44px] px-3 underline" x-on:click="unmark('{{ $kind }}')">رجّع</button>
                </div>
                <button type="button" x-show="!isDone('{{ $kind }}')" @if ($isDone) x-cloak @endif class="mt-3 w-full min-h-[52px] rounded-[16px] border-2 border-green text-green text-[17px] font-bold" x-on:click="mark('{{ $kind }}')">علّمت إنها خلصت ✓</button>
            @elseif ($isDone && $mk)
                <div class="mt-2 text-[13px] text-muted">{{ $mk->how === 'tasmee' ? 'اتعلّمت بالتسميع' : 'اتعلّمت ✓' }}</div>
            @endif
            @if ($isNext)
                <div class="grid grid-cols-2 gap-3 mt-4">
                    @if ($audioOn)
                        {{-- UPDATE-08 W0: see + hear — the Mushaf at these ayat, marked, playing (×5 for the new portion) with the repeat sheet --}}
                        <a href="{{ \App\Support\MushafLink::url($child, $it['surah'], $it['from'], $it['to'], true, ($it['wf'] ?? 1) > 1 ? $it['wf'] : null, null, $k === 'new' ? 5 : null) }}" wire:navigate
                           class="min-h-[56px] rounded-[16px] border-2 border-accent text-accent text-[18px] font-bold flex items-center justify-center">
                            <x-icon d="M3 14v-2a9 9 0 0 1 18 0v2M3 14h3v6H3zM18 14h3v6h-3z" class="w-[26px] h-[26px] ml-2" />اسمع</a>
                    @endif
                    @if ($canTeach)
                        <a href="{{ $taskUrl([$k, $label, $kind], $it) }}" class="{{ $audioOn ? '' : 'col-span-2' }} min-h-[56px] rounded-[16px] bg-deep text-on-deep text-[18px] font-bold flex items-center justify-center">
                            <x-icon d="M12 3a3 3 0 0 1 3 3v6a3 3 0 0 1-6 0V6a3 3 0 0 1 3-3zM5 11a7 7 0 0 0 14 0M12 18v3" class="w-[26px] h-[26px] ml-2" />سمّع</a>
                    @endif
                </div>
            @endif
            @if ($k === 'new' && \App\Services\Memory\SegmentationService::canEdit(auth()->user(), $child))
                {{-- UPDATE-07 W4: the split / daily amount is one tap away from today's new portion --}}
                <a href="{{ route('app.split.simple', [$child, $it['surah']]) }}" wire:navigate class="mt-2 flex items-center justify-center min-h-[44px] text-[14px] font-bold text-accent">✂ غيّر التقسيم (كام آية في اليوم)</a>
            @endif
        </div>
    @endforeach
    @if ($canFamily)
        {{-- UPDATE-05 W2: without a teacher the guardian IS the teacher automatically; the switch also gives it when a teacher exists --}}
        <div class="bg-surface rounded-[20px] border border-line px-4 py-3 flex items-center">
            <div class="flex-1 min-w-0"><div class="font-bold text-[15px]">ولي الأمر هو المحفظ</div>
                <div class="text-[13px] text-muted">{{ $hasTeacher ? 'ليه نفس صلاحيات المحفظ مع المحفظ' : 'مفيش محفظ — ولي الأمر هو المحفظ تلقائي' }}</div></div>
            @if ($hasTeacher)
                <button type="button" role="switch" aria-checked="{{ $familyOn ? 'true' : 'false' }}" wire:click="toggleFamily" class="min-h-[44px] px-4 rounded-full font-bold border-[1.5px] {{ $familyOn ? 'bg-deep border-deep text-on-deep' : 'border-pill-line' }}">{{ $familyOn ? 'شغال' : 'مقفول' }}</button>
            @else
                <span class="text-green font-bold">✓</span>
            @endif
        </div>
    @endif
    @if (! $tot)
        <div class="bg-surface rounded-[24px] border border-line p-5 text-[16px] text-muted">{{ $plan['new'] === null ? 'خلص الحفظ في الاتجاه ده — حدد هدف جديد.' : 'مفيش حاجة هنا النهارده.' }}</div>
    @endif
</div>

<div class="space-y-3.5 mt-3.5 lg:mt-0">
    {{-- goal --}}
    <div class="bg-surface rounded-[24px] border border-line p-5 space-y-3">
        @if ($goal)
            @php($done = $f['total'] ? (int) round(($f['total'] - $f['remaining']) / $f['total'] * 100) : 0)
            @php($st = $goal->status === 'paused' ? ['متوقف مؤقتًا', 'bg-gold-soft text-gold-ink'] : ($sl[$f['status'] ?? ''] ?? ['لسه بدري نتوقع', 'bg-paper text-muted']))
            <div class="flex items-center justify-between"><div class="text-[19px] font-bold">الهدف: {{ $goal->title }}</div><div class="text-[16px] font-bold text-accent">{{ ar($done) }}٪</div></div>
            <div class="h-3 bg-track rounded-full overflow-hidden"><div class="h-3 bg-green rounded-full" style="width: {{ max(2, $done) }}%"></div></div>
            <div class="text-[15px] text-muted leading-6"><span class="font-bold rounded-full px-2 py-0.5 {{ $st[1] }}">{{ $st[0] }}</span> ·
                {{ ar($f['remaining']) }} آية باقية · لحد {{ \App\Support\Ar::date($goal->due_date) }}
                @if ($f['actual_pace'] !== null && $f['forecast_date']) · بالسرعة دي يخلص {{ \App\Support\Ar::date(\Illuminate\Support\Carbon::parse($f['forecast_date'])) }}@endif</div>
        @else
            <div class="text-[17px]">لسه مفيش هدف لـ{{ $first }} — حدد هدف والخطة هتتظبط عليه.</div>
        @endif
        @can('setGoal', $child)<a href="{{ route('app.plan.setup', $child->id) }}" wire:navigate class="flex items-center justify-center text-center w-full min-h-[52px] rounded-[16px] border-2 border-accent text-accent text-[17px] font-bold">{{ $goal && in_array($goal->status, ['active', 'paused'], true) ? 'عدّل الهدف' : 'حدد هدف' }}</a>@endcan
    </div>
    {{-- stats --}}
    <div class="bg-surface rounded-[24px] border border-line py-5 grid grid-cols-3 divide-x divide-x-reverse divide-line text-center">
        <div><div class="text-[30px] font-bold text-green leading-tight">{{ ar($stats['surahs']) }}</div><div class="text-[14px] text-muted">سورة محفوظة</div></div>
        <div><div class="text-[30px] font-bold text-gold-ink leading-tight">{{ ar($stats['review']) }}</div><div class="text-[14px] text-muted">محتاجة مراجعة</div></div>
        <div><div class="text-[30px] font-bold leading-tight">{{ $stats['strength'] === null ? '—' : ar($stats['strength']).'٪' }}</div><div class="text-[14px] text-muted">قوة الحفظ</div></div>
    </div>
    {{-- quick tiles --}}
    @php($tiles = array_filter([
        ['الهدف', null, 'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20zM12 16a4 4 0 1 0 0-8 4 4 0 0 0 0 8z', 'bg-mint text-accent', 'goal'],
        auth()->user()->can('viewDeeds', $child) ? ['طاعاتي', route('app.deeds', $child), 'M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z', 'bg-gold-soft text-gold-ink', null] : null,
        ['التسميعات'.(($pv = \App\Livewire\App\Tasmeeat::pendingCount(auth()->user(), $child)) ? ' · محتاج مراجعة ('.ar($pv).')' : ''), route('app.tasmeeat', $child), 'M12 3a3 3 0 0 1 3 3v6a3 3 0 0 1-6 0V6a3 3 0 0 1 3-3zM5 11a7 7 0 0 0 14 0M12 18v3', $pv ? 'bg-gold-soft text-gold-ink' : 'bg-mint text-accent', null], // UPDATE-05 W3
        ['التقارير', route('app.reports', $child), 'M4 20V10M10 20V4M16 20v-7M22 20H2', 'bg-paper text-ink', null],
        \App\Policies\ChildPolicy::guardianLink(auth()->user(), $child) && Route::has('kid.enter') ? ['البستان', route('kid.enter', $child), 'M12 22V12M12 12C12 7 8 4 4 4c0 5 3 8 8 8zM12 12c0-5 4-8 8-8 0 5-3 8-8 8z', 'bg-mint text-accent', null] : null,
    ]))
    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-2 gap-3">
        @foreach ($tiles as [$label, $href, $icon, $tc, $act])
            @if ($act === 'goal')
                <a href="{{ route('app.plan.setup', $child->id) }}" wire:navigate class="bg-surface rounded-[22px] border border-line p-4 min-h-[112px] flex flex-col items-start justify-between text-right">
                    <span class="w-14 h-14 rounded-[18px] {{ $tc }} flex items-center justify-center"><x-icon :d="$icon" class="w-[28px] h-[28px]" /></span><span class="text-[17px] font-bold mt-2">{{ $label }}</span></a>
            @else
                <a href="{{ $href }}" class="bg-surface rounded-[22px] border border-line p-4 min-h-[112px] flex flex-col items-start justify-between">
                    <span class="w-14 h-14 rounded-[18px] {{ $tc }} flex items-center justify-center"><x-icon :d="$icon" class="w-[28px] h-[28px]" /></span><span class="text-[17px] font-bold mt-2">{{ $label }}</span></a>
            @endif
        @endforeach
    </div>
 <livewire:app.listening-tasks :child="$child" :key="'lt-'.$child->id" />
    @if (\App\Services\Audio\Audio::available())
        {{-- UPDATE-06 W2 «حمّل الخطة»: today's items for offline listening --}}
        <div x-data="{ st: '', n: 0, t: 0 }" class="text-sm">
            <button type="button" class="min-h-[48px] font-bold text-accent" x-show="!st"
                    x-on:click="st = 'run'; window.khotaOffline.downloadRanges(@js(collect([$plan['new']])->filter()->merge($plan['near'] ?? [])->merge($plan['far'] ?? [])->map(fn ($x) => ['surah' => $x['surah'], 'from' => $x['from'], 'to' => $x['to']])->values()), {{ $child->id }}, (a, b) => { n = a; t = b }).then(() => st = 'done').catch(() => st = 'err')">⬇ حمّل تلاوة خطة النهارده للاستماع بدون نت</button>
            <span x-show="st === 'run'" x-text="'بيتنزل… ' + window.khotaDigits(n) + ' من ' + window.khotaDigits(t)"></span>
            <span x-show="!st" class="text-muted" x-data="{ z: '' }" x-init="window.khotaSizeSeen($el, () => 'r=' + @js(collect([$plan['new']])->filter()->merge($plan['near'] ?? [])->merge($plan['far'] ?? [])->map(fn ($x) => $x['surah'].':'.$x['from'].'-'.$x['to'])->implode(',')), (v) => z = v)" x-text="z" data-size-label></span>
            <span x-show="st === 'done'" class="text-green">اتنزلت ✓</span>
            <span x-show="st === 'err'" class="text-red">التنزيل فشل — جرّب تاني.</span>
        </div>
    @endif
    <x-medal-strip :child="$child" />
    <button type="button" wire:click="refreshPlan" class="text-sm text-accent font-bold min-h-[48px]">تحديث الخطة</button>
    <div class="text-xs text-muted">الاتجاه: {{ $plan['direction'] === 'forward' ? 'من الفاتحة للأمام' : 'من الناس للبقرة' }} · الخطة بتتحسب كل يوم الساعة ٣ الفجر.</div>

</div>
</div>
