@php($pill = fn ($on) => 'min-h-[48px] px-3 rounded-full text-[13px] font-bold border-[1.5px] m-[3px] '.($on ? 'bg-deep border-deep text-on-deep' : 'bg-surface border-pill-line text-ink').(! $canEdit ? ' opacity-60' : ''))
<div class="bg-surface rounded-t-2xl p-4 space-y-3">
    <div class="flex justify-between items-center pl-12">
        <strong class="text-[17px]">سورة {{ $name }}</strong>
        <span class="text-xs text-muted">{{ ar($ayat) }} آية · {{ ar(count($segs)) }} جزء</span>
    </div>
    @if (collect($segs)->contains(fn ($g) => ! empty($g['prior'])) && $canTeach)
        <a href="{{ route('app.prior', $child) }}" class="block text-xs font-bold text-accent">فيها رصيد سابق — عدّله من «حافظ إيه قبل كده؟» ←</a>
    @endif
    <div class="max-h-[170px] overflow-y-auto space-y-1.5" wire:loading.class="opacity-60">
        @foreach ($segs as $g)
            @php($pct = $g['s'] === null ? 0 : (int) round($g['s'] * 100))
            @php($cat = \App\Services\Memory\Strength::CATS[$g['c']])
            <div class="flex items-center text-[13px]" wire:key="sg-{{ $g['id'] }}">
                <span class="w-[88px] flex-shrink-0 text-text-2 leading-4 ml-2">{{ $g['label'] }}@if (! empty($g['prior']))<span class="block text-[10px] text-accent font-bold" title="رصيد سابق: كان حافظه قبل «خُطى»">رصيد سابق</span>@endif</span>
                <div class="flex-1 h-2 bg-track rounded overflow-hidden"><div class="h-2" style="width: {{ $pct }}%; background: {{ $cat['color'] }}"></div></div>
                <span class="w-[72px] flex-shrink-0 text-xs font-bold mr-2" style="color: {{ $cat['text'] }}">{{ $g['s'] === null ? 'لسه' : $cat['label'].' '.ar($pct).'٪' }}</span>
                {{-- UPDATE-08 W0: ▶ = the Mushaf at this part, marked, playing ×3 (see + hear, repeat sheet open) --}}
                @if ($audio)<a href="{{ \App\Support\MushafLink::url($child, $surah, $g['from'], $g['to'], true, $g['part'] ? $g['wf'] : null, $g['part'] ? $g['wt'] : null, 3) }}" wire:navigate
                    class="w-11 h-11 flex-shrink-0 rounded-full bg-mint text-accent flex items-center justify-center" aria-label="افتح الجزء في المصحف واسمعه وكرّره"><svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 4v16l13-8z"/></svg></a>@endif
            </div>
        @endforeach
    </div>

    <div class="grid grid-cols-3 gap-2">
        @if ($canTeach && \Illuminate\Support\Facades\Route::has('app.tasmee'))
            <a href="{{ route('app.tasmee', [$child, 'surah' => $surah]) }}" class="min-h-[56px] flex items-center justify-center rounded-btn bg-deep text-on-deep text-[17px] font-bold">سمّع</a>
        @endif
        @if ($audio)
            <a href="{{ \App\Support\MushafLink::url($child, $surah) }}" wire:navigate class="min-h-[56px] flex items-center justify-center rounded-btn border-[1.5px] border-accent text-accent text-[17px] font-bold">اسمع</a>
        @endif
        <a href="{{ \App\Support\MushafLink::url($child, $surah) }}" wire:navigate class="min-h-[56px] flex items-center justify-center rounded-btn border-[1.5px] border-pill-line text-[15px] font-bold text-center leading-5">افتح في المصحف</a>
    </div>

    @if ($canTeach || auth()->user()->isStaffWide())
    {{-- UPDATE-07 W4: ONE clear way to split — «قسّم» opens the simple screen (daily amount → preview → save; manual cuts inside) --}}
    <div id="split" class="bg-paper rounded-tile p-2.5 space-y-2">
        @if ($canEdit)
            <a href="{{ route('app.split.simple', [$child, $surah]) }}" wire:navigate class="min-h-[52px] flex items-center justify-center rounded-btn bg-deep text-on-deep text-[16px] font-bold">✂ قسّم السورة <span class="text-xs font-normal opacity-80 mr-2">(كام آية في اليوم)</span></a>
        @endif
        <div class="flex items-center flex-wrap text-sm">
            <span class="text-xs text-muted ml-2">مين بيحدد التقسيم</span>
            @if ($child->halaqa_id)
                <button type="button" class="{{ $pill($owner === 'teacher') }}" @if ($canTeach) wire:click="setOwner('teacher')" @else disabled @endif>المحفظ</button>
            @endif
            @if ($hasFamily || ! $child->halaqa_id)
                <button type="button" class="{{ $pill($owner === 'parent') }}" @if ($canTeach) wire:click="setOwner('parent')" @else disabled @endif>ولي الأمر</button>
            @endif
        </div>
        @if ($error)<div class="text-xs text-red" role="alert">{{ $error }}</div>@endif
        <div class="text-xs text-muted leading-[1.6]">التقسيم ده خاص بـ{{ $child->name }} بس، وحدده {{ $ownerName }}.
            @if ($canTeach && ! $canEdit)<span class="text-gold-ink">التقسيم دلوقتي بيحدده {{ $owner === 'parent' ? 'ولي الأمر' : 'المحفظ' }}.</span>@endif</div>
    </div>
    @endif

</div>
