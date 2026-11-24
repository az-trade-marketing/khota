{{-- UPDATE-09 W3 «الجدول» (boards V2Schedule + V2EditDay): the week, day by day; tap any day from today on → the edit sheet.
     The following days re-flow on the server (ScheduleService); memorised parts never change. --}}
@extends('layouts.app')
@section('content')
@php($D = \App\Http\Controllers\V2Controller::DAYS)
@php($M = \App\Http\Controllers\V2Controller::MONTHS)
@php($finish = \App\Http\Controllers\V2Controller::finishText($proj))
@php($js = [])
@foreach ($rows as $r)
    @php($js[$r['date']] = ['date' => $r['date'], 'past' => \Illuminate\Support\Carbon::parse($r['date'])->lt(today()),
        'title' => $D[\Illuminate\Support\Carbon::parse($r['date'])->dayOfWeek].' '.ar(\Illuminate\Support\Carbon::parse($r['date'])->day).' '.$M[\Illuminate\Support\Carbon::parse($r['date'])->month],
        'kind' => $r['kind'], 'name' => $r['new'] ? $quran->name($r['new']['s']) : null,
        'new' => $r['new'] ? ['s' => $r['new']['s'], 'from' => $r['new']['from'], 'to' => $r['new']['to'], 'max' => $quran->ayatCount($r['new']['s'])] : null])
@endforeach
<div data-v2-screen="schedule" class="flex flex-col gap-3" x-data="khotaSchedule(@js(['child' => $child->id, 'editUrl' => route('app.schedule.day', $child), 'canEdit' => $canEdit, 'rows' => $js, 'undoSec' => (int) config('v2.undo_seconds', 10), 'finish' => $finish]))" x-init="initUndo()">
    <div class="flex items-start gap-3">
        <div class="flex-1 min-w-0">
            <h1 class="text-[26px] font-bold leading-tight">جدول {{ $first }}</h1>
            @if ($canEdit)<p class="text-[15px] text-muted">دوس على أي يوم عشان تعدّله</p>@endif
        </div>
        @if ($canEdit && auth()->user()->can('setGoal', $child))
            <a href="{{ route('app.plan.setup', $child) }}" class="h-[52px] px-4 rounded-[18px] border-2 border-deep text-deep font-bold flex items-center flex-shrink-0">غيّر الخطة</a>
        @endif
        <a href="{{ route('more') }}" class="w-[52px] h-[52px] rounded-[18px] bg-surface flex items-center justify-center flex-shrink-0" aria-label="حسابي والمزيد"><x-icon d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21a8 8 0 0 1 16 0" class="w-[26px] h-[26px]" /></a>
        <button type="button" class="w-[52px] h-[52px] rounded-[18px] bg-surface flex items-center justify-center flex-shrink-0" aria-label="مساعدة" x-on:click="$dispatch('khota-v2-help', 'schedule')">
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M9.5 9a2.5 2.5 0 1 1 3.5 2.3c-.7.4-1 1-1 1.7M12 17h.01"/></svg></button>
    </div>

    @if ($finish)
        <div class="bg-deep text-on-deep rounded-[20px] px-4 py-3 flex items-center gap-3" data-finish>
            <span class="flex-1 text-[16px] font-bold leading-snug">ماشي كده هيخلّص <span class="text-banner-gold">{{ $finish['title'] }}</span> يوم {{ $finish['date'] }}</span>
            @if ($finish['pct'] !== null)<span class="text-[22px] font-bold text-gold">٪{{ ar($finish['pct']) }}</span>@endif
        </div>
    @elseif (! $proj['goal'] && auth()->user()->can('setGoal', $child))
        <a href="{{ route('app.plan.setup', $child) }}" class="bg-gold-soft text-gold-ink rounded-[20px] px-4 py-3 font-bold">لسه مفيش هدف — نعمل خطة؟</a>
    @endif

    {{-- week navigation + month toggle --}}
    <div class="flex items-center gap-2">
        <a href="{{ route('app.schedule', [$child, 'w' => $start->copy()->subWeek()->toDateString()] + (request()->boolean('m') ? ['m' => 1] : [])) }}" class="w-12 h-12 rounded-[16px] bg-surface flex items-center justify-center" aria-label="الأسبوع اللي فات"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg></a>
        <div class="flex-1 text-center text-[16px] font-bold">
            {{ $start->isSameWeek(today()) || ($start->lte(today()) && $start->copy()->addDays(6)->gte(today())) ? 'الأسبوع ده · ' : '' }}{{ ar($start->day) }} – {{ ar($start->copy()->addDays(6)->day) }} {{ $M[$start->copy()->addDays(6)->month] }}
        </div>
        <a href="{{ route('app.schedule', [$child, 'w' => $start->copy()->addWeek()->toDateString()] + (request()->boolean('m') ? ['m' => 1] : [])) }}" class="w-12 h-12 rounded-[16px] bg-surface flex items-center justify-center" aria-label="الأسبوع الجاي"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg></a>
        <a href="{{ route('app.schedule', [$child, 'w' => $start->toDateString()] + (request()->boolean('m') ? [] : ['m' => 1])) }}" class="h-12 px-3 rounded-[16px] {{ $month ? 'bg-deep text-on-deep' : 'bg-surface' }} flex items-center font-bold text-[15px]" aria-pressed="{{ $month ? 'true' : 'false' }}">الشهر</a>
    </div>

    @if ($month)
        <div class="bg-surface rounded-[20px] p-3" data-month>
            <div class="text-center font-bold mb-2">{{ $M[$month['start']->month] }} {{ ar($month['start']->year) }}</div>
            <div class="grid grid-cols-7 gap-1 text-center text-[13px] text-muted mb-1">@foreach ([6, 0, 1, 2, 3, 4, 5] as $wd)<span>{{ mb_substr($D[$wd], 0, 3) }}</span>@endforeach</div>
            <div class="grid grid-cols-7 gap-1">
                @for ($i = 0; $i < ($month['start']->dayOfWeek + 1) % 7; $i++)<span></span>@endfor
                @foreach ($month['days'] as $k => $st)
                    @php($dd = \Illuminate\Support\Carbon::parse($k))
                    <a href="{{ route('app.schedule', [$child, 'w' => $k]) }}" class="h-11 rounded-[12px] flex flex-col items-center justify-center {{ $st === 'today' ? 'bg-gold-soft font-bold' : '' }}">
                        <span class="text-[14px]">{{ ar($dd->day) }}</span>
                        <span class="w-1.5 h-1.5 rounded-full {{ ['done' => 'bg-green', 'today' => 'bg-gold', 'off' => 'bg-line', 'missed' => 'bg-red', 'future' => 'bg-transparent', 'none' => 'bg-transparent'][$st] ?? 'bg-transparent' }}"></span>
                    </a>
                @endforeach
            </div>
            <div class="flex justify-center gap-4 text-[13px] text-muted mt-2"><span>● <span class="text-green">اتعمل</span></span><span><span class="text-gold">●</span> النهارده</span><span>● إجازة</span></div>
        </div>
    @endif

    {{-- the week --}}
    <div class="flex flex-col gap-2" role="list">
        @foreach ($rows as $r)
            @php($dd = \Illuminate\Support\Carbon::parse($r['date']))
            @php($isPast = $dd->lt(today()))
            @php($tag = $isPast ? 'a' : 'button')
            <{{ $tag }} role="listitem" data-day-row data-date="{{ $r['date'] }}" @if ($dd->isToday()) data-today @elseif ($dd->isTomorrow()) data-tomorrow @elseif (! $isPast) data-future @endif
                @if ($isPast && ! empty($r['recitation'])) href="{{ route('app.tasmeeat', $child) }}" @elseif ($isPast) href="#" aria-disabled="true" @else type="button" x-on:click="pick('{{ $r['date'] }}')" @endif
                class="w-full text-right bg-surface rounded-[20px] px-4 py-3 flex items-center gap-3 border-2 {{ $dd->isToday() ? 'border-gold' : 'border-transparent' }} {{ $isPast ? 'opacity-90' : '' }}">
                <span class="w-14 flex flex-col items-center flex-shrink-0">
                    <span class="text-[14px] text-muted">{{ $D[$dd->dayOfWeek] }}</span>
                    <span class="text-[22px] font-bold leading-tight">{{ ar($dd->day) }}</span>
                </span>
                <span class="flex-1 min-w-0">
                    @if ($r['kind'] === 'off')
                        <span class="block text-[18px] font-bold text-muted">إجازة</span>
                    @elseif ($r['label_new'])
                        <span class="block text-[18px] font-bold truncate">حفظ: {{ $r['label_new'] }}</span>
                        @if ($r['label_review'])<span class="block text-[14px] text-muted truncate">مراجعة: {{ $r['label_review'] }}</span>@endif
                    @elseif ($r['label_review'])
                        <span class="block text-[18px] font-bold truncate">مراجعة {{ $r['label_review'] }}</span>
                        @if ($r['kind'] === 'postpone')<span class="block text-[14px] text-muted">الحفظ اتأجّل يوم</span>@endif
                    @else
                        <span class="block text-[17px] text-muted">{{ $isPast ? '—' : ($r['kind'] === 'review' || $r['kind'] === 'postpone' ? 'مراجعة' : '—') }}</span>
                    @endif
                    @if ($isPast && ! empty($r['result']))<span class="block text-[14px] text-accent font-bold">{{ $r['result'] }}</span>@endif
                </span>
                @if ($r['state'] === 'done')
                    <span class="w-10 h-10 rounded-full bg-green text-white flex items-center justify-center flex-shrink-0" aria-label="اتعمل"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg></span>
                @elseif ($dd->isToday())
                    <span class="h-9 px-3 rounded-full bg-gold text-on-gold text-[14px] font-bold flex items-center flex-shrink-0">النهارده</span>
                @elseif (! $isPast && $canEdit)
                    <span class="w-10 h-10 rounded-[14px] bg-paper flex items-center justify-center flex-shrink-0" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20h4L19 9l-4-4L4 16zM14 6l4 4"/></svg></span>
                @endif
            </{{ $tag }}>
        @endforeach
    </div>

    <div class="flex gap-2">
        <a href="{{ route('app.schedule.pdf', [$child, 'w' => $start->toDateString()]) }}" class="flex-1 min-h-[48px] rounded-btn bg-surface flex items-center justify-center font-bold">🖨 اطبع الجدول</a>
        @php($share = 'جدول '.$first.' — الأسبوع ده:'."\n".collect($rows)->map(fn ($r) => $D[\Illuminate\Support\Carbon::parse($r['date'])->dayOfWeek].': '.($r['kind'] === 'off' ? 'إجازة' : ($r['label_new'] ? 'حفظ '.$r['label_new'] : ($r['label_review'] ? 'مراجعة '.$r['label_review'] : '—'))))->implode("\n"))
        <a href="https://wa.me/?text={{ rawurlencode($share) }}" target="_blank" rel="noopener" class="flex-1 min-h-[48px] rounded-btn bg-surface flex items-center justify-center font-bold">ابعته واتساب</a>
    </div>

    {{-- the edit sheet (board V2EditDay) --}}
    <div x-show="open" x-cloak class="fixed inset-0 z-[55] bg-ink bg-opacity-40" x-on:click="open = false"></div>
    <div x-show="open" x-cloak role="dialog" aria-modal="true" :aria-label="d && d.title" data-day-sheet
         class="fixed bottom-0 inset-x-0 z-[56] bg-surface rounded-t-[28px] max-w-[640px] mx-auto px-5 pt-3 pb-6 max-h-[92vh] overflow-y-auto" x-on:keydown.escape.window="open = false">
        <template x-if="d">
            <div class="flex flex-col gap-3">
                <div class="w-12 h-1.5 bg-line rounded-full mx-auto"></div>
                <div class="flex items-start gap-3">
                    <div class="flex-1"><div class="text-[24px] font-bold" x-text="d.title"></div><div class="text-[15px] text-muted">عدّل اللي {{ $first === 'حفظي' ? 'هتحفظه' : $first.' هيحفظه' }} اليوم ده</div></div>
                    <button type="button" class="w-12 h-12 rounded-[16px] bg-paper flex items-center justify-center" aria-label="اقفل" x-on:click="open = false"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg></button>
                </div>
                <template x-if="d.new">
                    <div class="bg-paper rounded-[22px] p-4">
                        <div class="text-[15px] font-bold text-muted">الحفظ · سورة <span x-text="d.name"></span> من آية <span x-text="khotaDigits(d.new.from)"></span></div>
                        <div class="flex items-center gap-3 mt-2">
                            <button type="button" data-sheet-minus class="w-[60px] h-[60px] rounded-[18px] border-2 border-deep text-deep text-[30px] font-bold disabled:opacity-30" :disabled="to <= d.new.from" x-on:click="minus()" aria-label="أقل">−</button>
                            <div class="flex-1 text-center"><div class="text-[30px] font-bold text-accent">لحد آية <span x-text="khotaDigits(to)"></span></div><div class="text-[14px] text-muted"><span x-text="khotaDigits(count())"></span> <span x-text="count() === 1 ? 'آية' : (count() === 2 ? 'آيتين' : 'آيات')"></span></div></div>
                            <button type="button" data-sheet-plus class="w-[60px] h-[60px] rounded-[18px] bg-deep text-on-deep text-[30px] font-bold disabled:opacity-30" :disabled="to >= d.new.max" x-on:click="plus()" aria-label="أكتر">+</button>
                        </div>
                    </div>
                </template>
                <div class="grid grid-cols-3 gap-2">
                    <button type="button" class="min-h-[76px] rounded-[18px] border border-line flex flex-col items-center justify-center gap-1 font-bold" x-on:click="send('postpone')"><span aria-hidden="true">‹</span>أجّله ليوم</button>
                    <button type="button" class="min-h-[76px] rounded-[18px] border border-line flex flex-col items-center justify-center gap-1 font-bold" x-on:click="send('off')"><span aria-hidden="true">☾</span>خليه إجازة</button>
                    <button type="button" class="min-h-[76px] rounded-[18px] border border-line flex flex-col items-center justify-center gap-1 font-bold" x-on:click="send('review')"><span aria-hidden="true">⇄</span>مراجعة بس</button>
                </div>
                <button type="button" class="text-[15px] text-accent font-bold min-h-[44px]" x-on:click="more = !more" :aria-expanded="more">المزيد</button>
                <div x-show="more" class="flex flex-col gap-2">
                    <label class="text-[15px] font-bold" for="sched-surah">بدّل السورة من اليوم ده</label>
                    <select id="sched-surah" x-model.number="surah" class="h-12 rounded-[14px] border border-line bg-surface px-3">
                        <option value="0">— اختار سورة —</option>
                        @foreach ($surahs as $s)<option value="{{ $s['n'] }}">{{ ar($s['n']) }}. {{ $s['name'] }}</option>@endforeach
                    </select>
                    <button type="button" class="min-h-[48px] rounded-[14px] bg-paper font-bold" x-on:click="send('clear')">رجّع اليوم ده زي ما كان</button>
                    @if ($groupKids)
                        <button type="button" class="min-h-[48px] rounded-[14px] bg-paper font-bold" x-on:click="send('off', { group: 1 })">إجازة للمجموعة كلها اليوم ده</button>
                    @endif
                </div>
                <p class="text-[14px] text-muted text-center">باقي الأيام هتتظبط لوحدها، واللي اتحفظ مش هيتغيّر.</p>
                <button type="button" data-sheet-save class="h-[60px] rounded-[20px] bg-deep text-on-deep text-[20px] font-bold disabled:opacity-60" :disabled="busy" x-on:click="save()">احفظ التعديل</button>
            </div>
        </template>
    </div>

    {{-- 10-second undo --}}
    <div x-show="undo" x-cloak class="fixed bottom-24 inset-x-3 z-[57] max-w-md mx-auto bg-deep text-on-deep rounded-[18px] px-4 py-2 flex items-center" role="status" data-undo-toast>
        <span class="flex-1 font-bold" x-text="undo && undo.label + ' ✓'"></span>
        <button type="button" class="min-h-[44px] px-3 font-bold text-gold" x-on:click="doUndo()">رجّع</button>
    </div>
</div>
@include('v2.partials.help')
@endsection
