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
                <span class="w-[88px] flex-shrink-0 text-text-2 leading-4 ml-2">{{ $g['label'] }}@if (! empty($g['prior']))<span class="block text-[10px] text-accent font-bold" title="رصيد سابق: كان حافظه قبل «خُطا»">رصيد سابق</span>@endif</span>
                <div class="flex-1 h-2 bg-track rounded overflow-hidden"><div class="h-2" style="width: {{ $pct }}%; background: {{ $cat['color'] }}"></div></div>
                <span class="w-[72px] flex-shrink-0 text-xs font-bold mr-2" style="color: {{ $cat['text'] }}">{{ $g['s'] === null ? 'لسه' : $cat['label'].' '.ar($pct).'٪' }}</span>
                @if ($audio)<button type="button" class="w-8 h-8 flex-shrink-0 text-accent" aria-label="اسمع الجزء وكرّره"
                    x-on:click="$dispatch('khota-play', { surah: {{ $surah }}, from: {{ $g['from'] }}, to: {{ $g['to'] }}, wf: {{ $g['part'] ? $g['wf'] : 'null' }}, wt: {{ $g['part'] ? $g['wt'] : 'null' }}, child: {{ $child->id }}, preset: { each: 3, pause: 1 } })">▶</button>@endif
            </div>
        @endforeach
    </div>

    <div class="grid grid-cols-3 gap-2">
        @if ($canTeach && \Illuminate\Support\Facades\Route::has('app.tasmee'))
            <a href="{{ route('app.tasmee', [$child, 'surah' => $surah]) }}" class="min-h-[56px] flex items-center justify-center rounded-btn bg-deep text-on-deep text-[17px] font-bold">سمّع</a>
        @endif
        @if ($audio)
            <button type="button" class="min-h-[56px] rounded-btn border-[1.5px] border-accent text-accent text-[17px] font-bold" x-on:click="$dispatch('khota-play', { surah: {{ $surah }}, child: {{ $child->id }} })">اسمع</button>
        @endif
        <a href="{{ route('app.mushaf', [$child, 'surah' => $surah]) }}" class="min-h-[56px] flex items-center justify-center rounded-btn border-[1.5px] border-pill-line text-[15px] font-bold text-center leading-5">افتح في المصحف</a>
    </div>

    @if ($canTeach || auth()->user()->isStaffWide())
    <details id="split" class="bg-paper rounded-tile" @if ($manual) open @endif x-init="if (location.hash === '#split') { $el.open = true; $nextTick(() => $el.scrollIntoView({ block: 'start' })) }">
    <summary class="min-h-[48px] px-3 flex items-center cursor-pointer text-[15px] font-bold">تقسيم السورة <span class="text-xs text-muted font-normal mr-2">(إعدادات)</span></summary>
    <div class="p-2.5 pt-0 space-y-2">
        
        <div class="flex items-center flex-wrap">
            <span class="text-xs text-muted w-[70px]">حجم الجزء</span>
            @foreach ([5, 10, 15, 20] as $k)
                <button type="button" class="{{ $pill($plan['mode'] === 'size' && $plan['size'] === $k && ! $manual) }}" @if ($canEdit) wire:click="setSize({{ $k }})" @else disabled @endif>{{ ar($k) }} آيات</button>
            @endforeach
            <button type="button" class="{{ $pill($plan['mode'] === 'manual' || $manual) }}" @if ($canEdit) wire:click="openManual" @else disabled @endif>تقسيم يدوي</button>
        </div>
        <div class="flex items-center flex-wrap">
            <span class="text-xs text-muted w-[70px]">مين بيحدد</span>
            @if ($child->halaqa_id)
                <button type="button" class="{{ $pill($owner === 'teacher') }}" @if ($canTeach) wire:click="setOwner('teacher')" @else disabled @endif>المحفظ</button>
            @endif
            @if ($hasFamily || ! $child->halaqa_id)
                <button type="button" class="{{ $pill($owner === 'parent') }}" @if ($canTeach) wire:click="setOwner('parent')" @else disabled @endif>ولي الأمر</button>
            @endif
        </div>
        @if ($canEdit)
            {{-- UPDATE-04 W6 «أعد التقسيم»: on this learner's own daily amount — memorised parts are never touched --}}
            <div class="border-t border-line pt-2 space-y-2">
                <div class="text-[14px] font-bold">أعد التقسيم <span class="text-xs text-muted font-normal">— اللي لسه متحفظش بس</span></div>
                <div class="flex flex-wrap -m-[3px]">
                    @foreach (\App\Services\Memory\SegmentationService::PRESETS as $pk => [$pm, $pn, $pl])
                        <button type="button" class="{{ $pill(false) }} m-[3px]" wire:click="resplit('{{ $pm }}', {{ $pn }})">{{ $pl }} <span class="text-[11px] font-normal mr-1">({{ $pm === 'page' ? 'صفحة' : ar($pn).' آيات' }})</span></button>
                    @endforeach
                </div>
                <div class="flex items-center flex-wrap">
                    <select wire:model.live="rMethod" aria-label="التقسيم بـ" class="min-h-[48px] rounded-btn border border-pill-line bg-surface px-2 text-sm ml-2">
                        <option value="ayat">آيات</option><option value="lines">سطور</option><option value="half_page">نص صفحة</option><option value="page">صفحة</option>
                    </select>
                    @if (in_array($rMethod, ['ayat', 'lines'], true))
                        <button type="button" class="w-11 h-11 rounded-full border border-pill-line font-bold" wire:click="$set('rN', {{ max(1, $rN - 1) }})" aria-label="أقل">−</button>
                        <span class="min-w-[44px] text-center font-bold">{{ ar($rN) }}</span>
                        <button type="button" class="w-11 h-11 rounded-full border border-pill-line font-bold" wire:click="$set('rN', {{ min(60, $rN + 1) }})" aria-label="أكتر">+</button>
                    @endif
                    <x-btn class="mr-2" wire:click="resplit('{{ $rMethod }}', {{ $rN }})">قسّم</x-btn>
                </div>
            </div>
        @endif
        @if ($manual)
            <div class="border-t border-line pt-2">
                <div class="text-xs text-muted mb-1.5">اضغط على رقم الآية اللي يبدأ عندها جزء جديد:</div>
                <div class="grid gap-1" style="grid-template-columns: repeat(auto-fill, minmax(38px, 1fr))">
                    @for ($a = 1; $a <= $ayat; $a++)
                        <button type="button" wire:click="toggleStart({{ $a }})" class="min-h-[48px] rounded-lg text-[13px] font-bold border {{ in_array($a, $starts, true) || $a === 1 ? 'bg-deep text-on-deep border-deep' : 'bg-surface border-pill-line' }}">{{ ar($a) }}</button>
                    @endfor
                </div>
                <div class="flex mt-2"><x-btn wire:click="saveManual">حفظ التقسيم</x-btn><x-btn variant="ghost" class="mr-2" wire:click="$set('manual', false)">إلغاء</x-btn></div>
            </div>
        @endif
        @if ($error)<div class="text-xs text-red" role="alert">{{ $error }}</div>@endif
        <div class="text-xs text-muted leading-[1.6]">التقسيم ده خاص بـ{{ $child->name }} بس، وحدده {{ $ownerName }}. السور القصيرة بتفضل جزء واحد.
            @if ($canTeach && ! $canEdit)<span class="text-gold-ink">التقسيم دلوقتي بيحدده {{ $owner === 'parent' ? 'ولي الأمر' : 'المحفظ' }}.</span>@endif</div>
        @if ($canEdit && \Illuminate\Support\Facades\Route::has('app.split'))
            <a href="{{ route('app.split', [$child, $surah]) }}" class="inline-block text-xs font-bold text-green">قسّم آية طويلة بالكلمات ←</a>
        @endif
    </div>
    </details>
    @endif

</div>
