<div class="space-y-3">
    <div class="flex items-center justify-between">
        <h1 class="text-xl font-bold">{{ $step === 'form' ? 'أضف طفل' : 'اتضاف ✓' }}</h1>
        <a href="{{ route('parent.home') }}" class="text-sm font-bold text-accent min-h-[48px] flex items-center">أولادي ←</a>
    </div>

    @if ($step === 'form')
        <ol class="flex space-x-1.5 text-[11px] font-bold text-muted" aria-label="الخطوات">
            @foreach (['بيانات الطفل', 'حافظ إيه قبل كده؟', 'حدد هدف'] as $i => $l)
                <li class="flex-1 rounded-full text-center py-1 {{ $i === 0 ? 'bg-deep text-on-deep' : 'bg-paper' }}">{{ ar($i + 1) }}. {{ $l }}</li>
            @endforeach
        </ol>
        <form wire:submit="save" class="bg-surface rounded-card border border-line p-4 space-y-4">
            <x-input label="اسم الطفل" model="name" autocomplete="off" maxlength="80" />

            <div>
                <div class="text-sm font-bold mb-1">عنده كام سنة؟</div>
                <div class="flex space-x-2 mb-2">
                    <x-pill :on="$ageMode === 'age'" wire:click="$set('ageMode', 'age')">السن</x-pill>
                    <x-pill :on="$ageMode === 'birth'" wire:click="$set('ageMode', 'birth')">تاريخ الميلاد</x-pill>
                </div>
                @if ($ageMode === 'age')
                    <x-input model="age" inputmode="numeric" maxlength="2" placeholder="مثلًا ٩" hint="لو مش فاكر تاريخ الميلاد بالظبط، السن كفاية." ltr />
                @else
                    <x-input type="date" model="birth_date" max="{{ now()->subDay()->toDateString() }}" ltr />
                @endif
            </div>

            <div>
                <div class="text-sm font-bold mb-1">ولد ولا بنت؟</div>
                <div class="flex space-x-2">
                    <x-pill :on="$gender === 'boy'" wire:click="$set('gender', 'boy')">ولد</x-pill>
                    <x-pill :on="$gender === 'girl'" wire:click="$set('gender', 'girl')">بنت</x-pill>
                </div>
            </div>

            <div>
                <div class="text-sm font-bold mb-1">إنت بالنسبة له</div>
                <div class="flex flex-wrap -m-1">
                    @foreach (\App\Livewire\Parent\AddChild::RELATIONS as $k => $l)
                        <x-pill class="m-1" :on="$relation === $k" wire:click="$set('relation', '{{ $k }}')">{{ $l }}</x-pill>
                    @endforeach
                </div>
            </div>

            <label class="flex items-start space-x-2 text-sm leading-6 min-h-[48px]">
                <input type="checkbox" wire:model="agree" class="w-5 h-5 mt-0.5 flex-shrink-0">
                <span>قريت <a href="{{ route('privacy') }}" target="_blank" class="text-accent font-bold underline">سياسة الخصوصية</a> وموافق إن بيانات الطفل تتسجل هنا (بتشوفها إنت والمسؤولين عنه بس).</span>
            </label>
            <x-field-error name="agree" />

            <x-btn type="submit" class="w-full" wire:loading.attr="disabled">احفظ وكمّل</x-btn>
        </form>
    @else
        @php($kidUrl = route('kid.login'))
        @php($first = explode(' ', $child->name)[0])
        @php($msg = "السلام عليكم يا {$first} 🌱\nده بستانك في «خُطى» — ادخل من هنا: {$kidUrl}\nالكود بتاعك: {$child->code}\nالرمز السري: ".ar($pin))
        <div class="bg-surface rounded-card border border-line p-4 space-y-3 text-center">
            <div class="text-sm text-muted">{{ $child->name }} اتضاف. ده الكود والرمز اللي هيدخل بيهم البستان بتاعه:</div>
            <div class="grid grid-cols-2 gap-2">
                <div class="bg-paper rounded-tile p-3"><div class="text-xs text-muted">الكود</div><div class="text-xl font-bold" dir="ltr">{{ $child->code }}</div></div>
                <div class="bg-paper rounded-tile p-3"><div class="text-xs text-muted">الرمز السري</div><div class="text-xl font-bold tracking-widest" dir="ltr" data-pin>{{ ar($pin) }}</div></div>
            </div>
            <p class="text-xs text-muted leading-5">الرمز بيظهر مرة واحدة بس — ابعته دلوقتي أو اكتبه عندك.</p>
            <a href="https://wa.me/?text={{ rawurlencode($msg) }}" target="_blank" rel="noopener" class="w-full inline-flex items-center justify-center min-h-[48px] rounded-btn bg-green text-white font-bold">ابعت للطفل على واتساب</a>
        </div>
        <x-btn href="{{ route('app.plan.setup', $child) }}" class="w-full" data-primary>كمّل: نعمل خطة لـ{{ $first }}</x-btn>
        <a href="{{ route('app.prior', ['child' => $child]) }}" class="block text-center text-accent font-bold min-h-[48px] leading-[48px]">حافظ حاجة قبل كده؟ (ممكن بعدين)</a>
    @endif
</div>
