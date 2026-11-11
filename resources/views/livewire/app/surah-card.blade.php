@php($pill = fn ($on) => 'min-h-[36px] px-3 rounded-full text-[13px] font-bold border-[1.5px] m-[3px] '.($on ? 'bg-deep border-deep text-on-deep' : 'bg-surface border-pill-line text-ink').(! $canEdit ? ' opacity-60' : ''))
<div class="bg-surface rounded-card p-3.5 border-2 border-accent space-y-2.5">
    <div class="flex justify-between items-center">
        <strong class="text-[17px]">سورة {{ $name }}</strong>
        <span class="text-xs text-muted">{{ ar($ayat) }} آية · {{ ar(count($segs)) }} مقطع</span>
    </div>
    <div class="max-h-[170px] overflow-y-auto space-y-1.5" wire:loading.class="opacity-60">
        @foreach ($segs as $g)
            @php($pct = $g['s'] === null ? 0 : (int) round($g['s'] * 100))
            @php($cat = \App\Services\Memory\Strength::CATS[$g['c']])
            <div class="flex items-center text-[13px]" wire:key="sg-{{ $g['id'] }}">
                <span class="w-[88px] flex-shrink-0 text-text-2 leading-4 ml-2">{{ $g['label'] }}</span>
                <div class="flex-1 h-2 bg-track rounded overflow-hidden"><div class="h-2" style="width: {{ $pct }}%; background: {{ $cat['color'] }}"></div></div>
                <span class="w-[72px] flex-shrink-0 text-xs font-bold mr-2" style="color: {{ $cat['text'] }}">{{ $g['s'] === null ? 'لسه' : $cat['label'].' '.ar($pct).'٪' }}</span>
                @if ($audio)<button type="button" class="w-8 h-8 flex-shrink-0 text-accent" aria-label="اسمع المقطع وكرّره"
                    x-on:click="$dispatch('khota-play', { surah: {{ $surah }}, from: {{ $g['from'] }}, to: {{ $g['to'] }}, wf: {{ $g['part'] ? $g['wf'] : 'null' }}, wt: {{ $g['part'] ? $g['wt'] : 'null' }}, child: {{ $child->id }}, preset: { each: 3, pause: 1 } })">▶</button>@endif
            </div>
        @endforeach
    </div>

    @if ($canTeach || auth()->user()->isStaffWide())
    <div class="bg-paper rounded-tile p-2.5 space-y-2">
        <div class="text-[13px] font-bold">تقسيم السور الطويلة</div>
        <div class="flex items-center flex-wrap">
            <span class="text-xs text-muted w-[70px]">حجم المقطع</span>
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
        @if ($manual)
            <div class="border-t border-line pt-2">
                <div class="text-xs text-muted mb-1.5">اضغط على رقم الآية اللي يبدأ عندها مقطع جديد:</div>
                <div class="grid gap-1" style="grid-template-columns: repeat(auto-fill, minmax(38px, 1fr))">
                    @for ($a = 1; $a <= $ayat; $a++)
                        <button type="button" wire:click="toggleStart({{ $a }})" class="min-h-[36px] rounded-lg text-[13px] font-bold border {{ in_array($a, $starts, true) || $a === 1 ? 'bg-deep text-on-deep border-deep' : 'bg-surface border-pill-line' }}">{{ ar($a) }}</button>
                    @endfor
                </div>
                <div class="flex mt-2"><x-btn wire:click="saveManual">حفظ التقسيم</x-btn><x-btn variant="ghost" class="mr-2" wire:click="$set('manual', false)">إلغاء</x-btn></div>
            </div>
        @endif
        @if ($error)<div class="text-xs text-red" role="alert">{{ $error }}</div>@endif
        <div class="text-xs text-muted leading-[1.6]">التقسيم ده خاص بـ{{ $child->name }} بس، وحدده {{ $ownerName }}. السور القصيرة بتفضل مقطع واحد.
            @if ($canTeach && ! $canEdit)<span class="text-gold-ink">التقسيم دلوقتي بيحدده {{ $owner === 'parent' ? 'ولي الأمر' : 'المحفظ' }}.</span>@endif</div>
        @if ($canEdit && \Illuminate\Support\Facades\Route::has('app.split'))
            <a href="{{ route('app.split', [$child, $surah]) }}" class="inline-block text-xs font-bold text-green">قسّم آية طويلة بالكلمات ←</a>
        @endif
    </div>
    @endif

    @if (\Illuminate\Support\Facades\Route::has('app.mushaf'))
        <a href="{{ route('app.mushaf', [$child, 'surah' => $surah]) }}" class="flex items-center justify-center min-h-[44px] rounded-tile bg-deep text-on-deep text-sm font-bold">افتح السورة في المصحف</a>
    @endif
</div>
