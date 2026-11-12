@php($opt = fn ($on) => 'min-h-[52px] px-3 rounded-btn border-[1.5px] text-[15px] font-bold text-right '.($on ? 'bg-deep border-deep text-on-deep' : 'bg-surface border-pill-line text-ink'))
<div>
@if ($open && $c)
    <div class="fixed top-0 bottom-0 left-0 right-0 z-40 bg-ink bg-opacity-40" wire:click="$set('open', false)"></div>
    <div role="dialog" aria-modal="true" aria-label="حدد هدف" class="fixed bottom-0 left-0 right-0 z-50 bg-surface rounded-t-2xl max-w-[640px] mx-auto max-h-[92vh] overflow-y-auto p-4 space-y-4 text-ink">
        <div class="flex items-center justify-between">
            <strong class="text-lg">هدف {{ $c->name }}</strong>
            <button type="button" class="w-12 h-12 text-muted" wire:click="$set('open', false)" aria-label="إغلاق">✕</button>
        </div>
        @if ($mode === 'edit' && $current)
            {{-- UPDATE-04 W6 «عدّل الهدف»: change anything, any time — the plan is recomputed from the real position; history kept --}}
            <div class="bg-paper rounded-card p-3 space-y-1">
                <div class="font-bold text-[17px]">{{ $current->title }}
                    @if ($current->status === 'paused')<span class="text-xs font-bold rounded-full px-2 py-0.5 bg-gold-soft text-gold-ink mr-1">متوقف مؤقتًا</span>@endif</div>
                <div class="text-sm text-muted">من {{ \App\Support\Ar::date($current->start_date) }} لحد {{ \App\Support\Ar::date($current->due_date) }}</div>
                <button type="button" class="mt-1 min-h-[44px] px-3 rounded-btn border border-accent text-accent text-sm font-bold" wire:click="changeScope">غيّر اللي هيحفظه</button>
            </div>
            <form wire:submit="saveEdit" class="space-y-3">
                <label class="block text-sm font-bold">لحد إمتى؟
                    <input type="date" wire:model="eDue" min="{{ now()->addDay()->toDateString() }}" class="mt-1 w-full min-h-[48px] rounded-btn border border-pill-line px-3" dir="ltr"></label>
                <x-field-error name="eDue" />
                <div><div class="text-sm font-bold mb-1">كام يوم في الأسبوع؟</div>
                    <div class="flex flex-wrap -m-[3px]">@for ($d = 1; $d <= 7; $d++)<button type="button" class="m-[3px] w-12 min-h-[48px] rounded-full border-[1.5px] font-bold {{ $eDays === $d ? 'bg-deep border-deep text-on-deep' : 'border-pill-line' }}" wire:click="$set('eDays', {{ $d }})">{{ ar($d) }}</button>@endfor</div></div>
                <div><div class="text-sm font-bold mb-1">الحفظ الجديد كل يوم</div>
                    <div class="flex items-center">
                        <button type="button" class="{{ $opt($eDaily === 0) }} ml-2" wire:click="$set('eDaily', 0)">تلقائي حسب الميعاد</button>
                        <button type="button" class="w-12 h-12 rounded-full border border-pill-line font-bold" wire:click="$set('eDaily', {{ max(1, $eDaily - 1) }})" aria-label="أقل">−</button>
                        <span class="min-w-[72px] text-center font-bold">{{ $eDaily ? ar($eDaily).' آيات' : '—' }}</span>
                        <button type="button" class="w-12 h-12 rounded-full border border-pill-line font-bold" wire:click="$set('eDaily', {{ min(60, max(1, $eDaily) + ($eDaily ? 1 : 0)) }})" aria-label="أكتر">+</button>
                    </div></div>
                <button class="w-full min-h-[52px] rounded-btn bg-deep text-on-deep font-bold">احفظ التعديل</button>
            </form>
            @if ($goalSurahs)
                <div><div class="text-sm font-bold mb-1">قسّم السورة على قد {{ explode(' ', $c->name)[0] }}</div>
                    <div class="flex flex-wrap -m-[3px]">
                        @foreach ($goalSurahs as $n => $nm)<a href="{{ route('app.map', [$c, 's' => $n]) }}#split" class="m-[3px] min-h-[44px] px-3 flex items-center rounded-full border border-pill-line text-sm">{{ $nm }}</a>@endforeach
                    </div></div>
            @endif
            <div class="flex">
                <button type="button" class="flex-1 min-h-[48px] rounded-btn border border-pill-line font-bold" wire:click="pause">{{ $current->status === 'paused' ? 'كمّل الهدف' : 'وقّف الهدف مؤقتًا' }}</button>
                <button type="button" class="flex-1 mr-2 min-h-[48px] rounded-btn font-bold {{ $confirmDelete ? 'bg-red text-white' : 'border border-red text-red' }}" wire:click="deleteGoal">{{ $confirmDelete ? 'متأكد؟ امسح الهدف' : 'امسح الهدف' }}</button>
            </div>
        @else
        <div class="grid grid-cols-3 gap-1.5 text-center text-xs font-bold" aria-label="الخطوات">
            @foreach (['يحفظ إيه؟', 'في قد إيه؟', 'الملخص'] as $i => $l)
                <div class="rounded-full py-1.5 {{ $step === $i + 1 ? 'bg-deep text-on-deep' : ($step > $i + 1 ? 'bg-mint text-accent' : 'bg-paper text-muted') }}">{{ ar($i + 1) }} {{ $l }}</div>
            @endforeach
        </div>

        @if ($step === 1)
            <div class="text-[16px] font-bold">{{ $c->name }} يحفظ إيه؟</div>
            <div class="grid grid-cols-2 gap-2">
                @foreach (\App\Livewire\App\GoalWizard::PICKS as $k => $l)
                    <button type="button" class="{{ $opt($what === $k) }}" wire:click="$set('what', '{{ $k }}')">{{ $l }}</button>
                @endforeach
                <button type="button" class="{{ $opt($what === 'surahs') }}" wire:click="$set('what', 'surahs')">سور معيّنة</button>
                <button type="button" class="{{ $opt($what === 'juzs') }}" wire:click="$set('what', 'juzs')">أجزاء</button>
                <button type="button" class="{{ $opt($what === 'continue') }} col-span-2" wire:click="$set('what', 'continue')">يكمّل من مكانه لحد…</button>
            </div>
            @if ($what === 'surahs')
                <div class="grid grid-cols-2 gap-2">
                    <label class="text-sm">من سورة<select wire:model="fromSurah" class="w-full min-h-[48px] rounded-btn border border-pill-line bg-surface px-2 mt-1">@foreach ($surahs as $n => $s)<option value="{{ $n }}">{{ ar($n) }} · {{ $s }}</option>@endforeach</select></label>
                    <label class="text-sm">لحد سورة<select wire:model="toSurah" class="w-full min-h-[48px] rounded-btn border border-pill-line bg-surface px-2 mt-1">@foreach ($surahs as $n => $s)<option value="{{ $n }}">{{ ar($n) }} · {{ $s }}</option>@endforeach</select></label>
                </div>
            @elseif ($what === 'juzs')
                <div class="grid grid-cols-2 gap-2">
                    <label class="text-sm">من الجزء<select wire:model="fromJuz" class="w-full min-h-[48px] rounded-btn border border-pill-line bg-surface px-2 mt-1">@for ($j = 30; $j >= 1; $j--)<option value="{{ $j }}">{{ ar($j) }}</option>@endfor</select></label>
                    <label class="text-sm">لحد الجزء<select wire:model="toJuz" class="w-full min-h-[48px] rounded-btn border border-pill-line bg-surface px-2 mt-1">@for ($j = 30; $j >= 1; $j--)<option value="{{ $j }}">{{ ar($j) }}</option>@endfor</select></label>
                </div>
            @elseif ($what === 'continue')
                <label class="text-sm block">لحد سورة<select wire:model="untilSurah" class="w-full min-h-[48px] rounded-btn border border-pill-line bg-surface px-2 mt-1">@foreach ($surahs as $n => $s)<option value="{{ $n }}">{{ ar($n) }} · {{ $s }}</option>@endforeach</select></label>
            @endif
        @elseif ($step === 2)
            <div class="text-[16px] font-bold">في قد إيه؟</div>
            <div class="grid grid-cols-2 gap-2">
                <button type="button" class="{{ $opt($howLong === 'duration') }}" wire:click="$set('howLong', 'duration')">مدة</button>
                <button type="button" class="{{ $opt($howLong === 'date') }}" wire:click="$set('howLong', 'date')">لحد تاريخ</button>
            </div>
            @if ($howLong === 'duration')
                <div class="flex items-center">
                    <input type="number" min="1" max="60" wire:model="amount" class="w-24 min-h-[48px] rounded-btn border border-pill-line px-3 text-center text-lg" aria-label="المدة">
                    <button type="button" class="{{ $opt($unit === 'weeks') }} mr-2" wire:click="$set('unit', 'weeks')">أسابيع</button>
                    <button type="button" class="{{ $opt($unit === 'months') }} mr-2" wire:click="$set('unit', 'months')">شهور</button>
                </div>
            @else
                <input type="date" wire:model="due" class="w-full min-h-[48px] rounded-btn border border-pill-line px-3" aria-label="الميعاد">
            @endif
            <x-field-error name="due" />
            <div>
                <div class="text-sm font-bold mb-1">بيحفظ كام يوم في الأسبوع؟</div>
                <div class="flex flex-wrap -m-1">
                    @for ($d = 1; $d <= 7; $d++)<button type="button" class="m-1 w-12 h-12 rounded-full border-[1.5px] font-bold {{ $days === $d ? 'bg-deep border-deep text-on-deep' : 'bg-surface border-pill-line' }}" wire:click="$set('days', {{ $d }})">{{ ar($d) }}</button>@endfor
                </div>
            </div>
        @else
            @php($f = $summary['f'])
            <div class="bg-mint rounded-card p-4 space-y-2 text-[16px] leading-7">
                <div class="font-bold text-lg">{{ $summary['goal']->title }}</div>
                <div>يعني حوالي <b>{{ ar($f['daily_pace']) }} آية في اليوم</b> (≈ {{ \App\Support\Ar::num($f['pages_per_day'], 1) }} صفحة، حوالي {{ ar($summary['mins']) }} دقيقة) — {{ ar($days) }} أيام في الأسبوع.</div>
                <div>يخلص يوم <b>{{ $summary['due'] }}</b> <span class="text-sm text-muted">({{ $summary['due_h'] }})</span></div>
                <div class="text-sm text-muted">باقي {{ ar($f['remaining']) }} آية من {{ ar($f['total']) }}.</div>
            </div>
            @if ($summary['fast'])<div class="bg-gold-soft text-gold-ink rounded-btn p-3 text-sm font-bold">الهدف ده أسرع من المعتاد لسنه (المعتاد حوالي {{ ar($summary['default']) }} آيات في اليوم). ممكن تطوّل المدة.</div>@endif
            @if ($existing && $confirmReplace)<div class="bg-red-soft text-red rounded-btn p-3 text-sm font-bold">في هدف شغال: «{{ $existing->title }}». لو حفظت، الهدف الجديد هيحل مكانه (القديم بيتسجل في التاريخ). اضغط «احفظ الهدف» تاني للتأكيد.</div>@endif
        @endif

        <div class="flex">
            @if ($step > 1)<button type="button" class="min-h-[52px] px-4 rounded-btn border-[1.5px] border-accent text-accent font-bold" wire:click="back">رجوع</button>@endif
            @if ($step < 3)
                <button type="button" class="flex-1 mr-2 min-h-[52px] rounded-btn bg-deep text-on-deep font-bold text-[16px]" wire:click="next">التالي</button>
            @else
                <button type="button" class="flex-1 mr-2 min-h-[52px] rounded-btn bg-deep text-on-deep font-bold text-[16px]" wire:click="save">احفظ الهدف</button>
            @endif
        </div>
        @endif
    </div>
@endif
</div>
