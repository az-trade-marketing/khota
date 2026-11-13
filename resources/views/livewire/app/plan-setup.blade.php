{{-- UPDATE-07 W3 «خطة الحفظ» — board docs/inbox/update-07-ref/design/Plan.png: 3 questions, big tiles, live summary, «ابدأ الخطة» --}}
<div class="space-y-3 pb-28 max-w-xl mx-auto">
    <div class="flex items-center">
        <a href="{{ route('app.plan', $child) }}" wire:navigate class="w-12 h-12 ml-3 flex items-center justify-center rounded-[14px] bg-surface border border-line text-xl" aria-label="رجوع">›</a>
        <div>
            <h1 class="text-[22px] font-bold leading-7">{{ $existing ? 'عدّل خطة' : 'خطة حفظ' }} {{ $first }}</h1>
            <p class="text-sm text-muted">٣ أسئلة بس، وكل حاجة تتعدّل بعدين</p>
        </div>
    </div>

    @if ($choices->count() > 1)
        <section class="bg-surface rounded-card border border-line p-3" aria-labelledby="ps-kids">
            <h2 id="ps-kids" class="font-bold text-sm mb-2">لمين الخطة دي؟ <span class="font-normal text-muted">(ممكن أكتر من طفل)</span></h2>
            <div class="flex flex-wrap -m-1">
                @foreach ($choices as $k)
                    @php($on = in_array($k->id, $kids, true))
                    <button type="button" wire:click="toggleKid({{ $k->id }})" aria-pressed="{{ $on ? 'true' : 'false' }}"
                            class="m-1 min-h-[44px] px-3 rounded-full border text-sm font-bold {{ $on ? 'bg-deep text-on-deep border-deep' : 'bg-surface border-pill-line' }}">{{ $on ? '✓ ' : '' }}{{ $k->name }}</button>
                @endforeach
            </div>
        </section>
    @endif

    <section class="bg-surface rounded-card border border-line p-4" aria-labelledby="ps-what">
        <h2 id="ps-what" class="font-bold text-[17px] mb-3"><span class="text-accent">١.</span> يحفظ إيه؟</h2>
        <div class="grid grid-cols-2 gap-2" role="radiogroup" aria-labelledby="ps-what">
            @foreach ($tiles as $k => [$label, $hint])
                @php($on = $what === $k)
                <button type="button" role="radio" aria-checked="{{ $on ? 'true' : 'false' }}" wire:click="$set('what', '{{ $k }}')"
                        class="min-h-[64px] rounded-[16px] border-2 px-2 py-2 text-center {{ $on ? 'border-green bg-mint' : 'border-line bg-surface' }}">
                    <span class="block font-bold text-[17px]">{{ $label }}</span>
                    <span class="block text-[12px] {{ $on ? 'text-accent' : 'text-muted' }}">{{ $hint }}</span>
                </button>
            @endforeach
        </div>
        @if ($what === 'surahs')
            <div class="grid grid-cols-2 gap-2 mt-3 text-sm">
                <label>من سورة<select wire:model.live="fromSurah" class="block w-full mt-1 min-h-[44px] rounded-btn border border-pill-line bg-surface px-2">@foreach ($surahs as $n => $s)<option value="{{ $n }}">{{ ar($n) }}. {{ $s }}</option>@endforeach</select></label>
                <label>لحد سورة<select wire:model.live="toSurah" class="block w-full mt-1 min-h-[44px] rounded-btn border border-pill-line bg-surface px-2">@foreach ($surahs as $n => $s)<option value="{{ $n }}">{{ ar($n) }}. {{ $s }}</option>@endforeach</select></label>
            </div>
        @endif
    </section>

    <section class="bg-surface rounded-card border border-line p-4" aria-labelledby="ps-pace">
        <h2 id="ps-pace" class="font-bold text-[17px] mb-3"><span class="text-accent">٢.</span> بسرعة قد إيه؟</h2>
        <div class="grid grid-cols-3 gap-2" role="radiogroup" aria-labelledby="ps-pace">
            @foreach (\App\Livewire\App\PlanSetup::PACES as $n => [$label, $icon])
                @php($on = $pace === $n)
                <button type="button" role="radio" aria-checked="{{ $on ? 'true' : 'false' }}" wire:click="$set('pace', {{ $n }})"
                        class="min-h-[64px] rounded-[16px] border-2 px-1 py-2 text-center {{ $on ? 'border-green bg-mint' : 'border-line bg-surface' }}">
                    <span class="block text-lg leading-6" aria-hidden="true">{{ $icon }}</span>
                    <span class="block font-bold">{{ $label }} {{ ar($n) }}</span>
                </button>
            @endforeach
        </div>
        <p class="text-[13px] text-muted mt-2">الرقم = آيات في اليوم · أو
            <button type="button" wire:click="$set('pace', 0)" class="font-bold text-accent underline min-h-[32px]">حدد تاريخ يخلص فيه</button></p>
        @if ($pace === 0)
            <div class="mt-2 text-sm">
                <label>يخلص يوم<input type="date" wire:model.live="due" min="{{ now()->addDay()->toDateString() }}" class="block w-full mt-1 min-h-[44px] rounded-btn border border-pill-line bg-surface px-2"></label>
                <x-field-error name="due" />
                @if ($perDay)<p class="mt-1 text-accent font-bold">يعني حوالي {{ ar($perDay) }} {{ $perDay > 10 ? 'آية' : 'آيات' }} في اليوم</p>@endif
            </div>
        @endif
    </section>

    <section class="bg-surface rounded-card border border-line p-4" aria-labelledby="ps-days">
        <h2 id="ps-days" class="font-bold text-[17px] mb-3"><span class="text-accent">٣.</span> أيام الحفظ</h2>
        <div class="flex -mx-0.5" role="group" aria-labelledby="ps-days">
            @foreach (\App\Livewire\App\PlanSetup::DAYS as $d => $label)
                @php($on = in_array($d, $days, true))
                <button type="button" wire:click="toggleDay({{ $d }})" aria-pressed="{{ $on ? 'true' : 'false' }}"
                        class="flex-1 mx-0.5 min-h-[48px] rounded-[12px] border text-[13px] font-bold {{ $on ? 'bg-deep text-on-deep border-deep' : 'bg-surface border-pill-line text-muted' }}">{{ $label }}</button>
            @endforeach
        </div>
        <p class="text-[13px] text-muted mt-2">الأيام اللي مش متعلّمة بتبقى مراجعة بس.</p>
    </section>

    {{-- live summary --}}
    <div class="bg-deep text-on-deep rounded-card p-4 flex items-center" role="status" aria-live="polite">
        <div class="w-12 h-12 ml-3 rounded-[14px] bg-gold flex items-center justify-center shrink-0" aria-hidden="true">
            <x-icon d="M8 2v4M16 2v4M3 9h18M5 4h14v17H5z" :size="24" class="text-deep" />
        </div>
        <div class="min-w-0">
            @if ($rem['ayat'] === 0)
                <div class="font-bold text-[17px]">{{ $first }} حافظ الجزء ده كله ✓</div>
                <div class="text-sm opacity-80">اختار حاجة تانية يحفظها</div>
            @else
                <div class="text-sm opacity-90">{{ $first }} هيخلّص {{ str_replace('ختم ', '', $goal->title) }}</div>
                <div class="font-bold text-[20px] leading-7">يوم {{ \App\Support\Ar::date($goal->due_date, false, false) }}</div>
                <div class="text-[13px] opacity-80">{{ ar($perDay) }} {{ $perDay > 10 ? 'آية' : 'آيات' }} · {{ ar(count($days)) }} {{ count($days) > 2 && count($days) < 11 ? 'أيام' : 'يوم' }} في الأسبوع · المراجعة تلقائي</div>
            @endif
        </div>
    </div>

    <details class="bg-surface rounded-card border border-line" @if ($more) open @endif x-on:toggle="$wire.set('more', $el.open)">
        <summary class="min-h-[52px] px-4 flex items-center cursor-pointer text-sm font-bold text-accent underline">إعدادات أكتر (تقسيم بإيدك، ترتيب السور، المراجعة)</summary>
        <div class="px-4 pb-4 space-y-3 text-sm">
            <div>
                <div class="font-bold mb-1">ترتيب الحفظ</div>
                <div class="grid grid-cols-2 gap-2">
                    @foreach (['backward' => 'من الناس للبقرة', 'forward' => 'من الفاتحة للناس'] as $k => $l)
                        <button type="button" wire:click="$set('direction', '{{ $k }}')" aria-pressed="{{ $direction === $k ? 'true' : 'false' }}" class="min-h-[44px] rounded-btn border {{ $direction === $k ? 'bg-deep text-on-deep border-deep font-bold' : 'border-pill-line' }}">{{ $l }}</button>
                    @endforeach
                </div>
            </div>
            <div class="flex items-center">
                <span class="flex-1"><b>المراجعة البعيدة كل يوم</b><span class="block text-xs text-muted">عدد الأجزاء الأضعف اللي بيراجعها</span></span>
                <button type="button" wire:click="$set('far', {{ max(0, $far - 1) }})" class="w-11 h-11 rounded-btn border border-pill-line text-xl" aria-label="أقل">−</button>
                <span class="w-10 text-center font-bold text-lg">{{ ar($far) }}</span>
                <button type="button" wire:click="$set('far', {{ min(20, $far + 1) }})" class="w-11 h-11 rounded-btn border border-pill-line text-xl" aria-label="أكتر">+</button>
            </div>
            @if (\Illuminate\Support\Facades\Route::has('app.split.simple'))
                <a href="{{ route('app.split.simple', $child) }}" wire:navigate class="flex min-h-[44px] items-center justify-center rounded-btn border border-accent text-accent font-bold">✂ غيّر التقسيم بإيدك</a>
            @endif
            @if ($existing)
                <div class="flex border-t border-line pt-3 [&>*]:m-1">
                    <x-btn variant="outline" wire:click="pause">{{ $existing->status === 'paused' ? 'رجّع الهدف يشتغل' : 'وقّف الهدف مؤقتًا' }}</x-btn>
                    <x-btn variant="ghost" class="text-red" wire:click="deleteGoal">{{ $confirmDelete ? 'متأكد؟ امسح الهدف' : 'امسح الهدف' }}</x-btn>
                </div>
            @endif
        </div>
    </details>

    <div class="fixed bottom-20 inset-x-0 px-4 z-20 sm:static sm:px-0">
        <button type="button" wire:click="save" wire:loading.attr="disabled" class="w-full max-w-xl mx-auto block min-h-[56px] rounded-[18px] bg-gold text-on-gold font-bold text-[19px] shadow-lg">
            {{ $existing ? 'احفظ الخطة' : 'ابدأ الخطة' }}{{ count($kids) > 1 ? ' لـ'.ar(count($kids)).' أطفال' : '' }}</button>
    </div>
</div>
