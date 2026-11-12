<div class="space-y-3">
    <h1 class="text-xl font-bold">التذكير</h1>
    <div class="bg-mint rounded-card p-4 text-sm leading-7 space-y-2" x-data="{ st: '{{ $subs ? 'on' : 'off' }}' }">
        <p><b>إزاي بيشتغل؟</b> في المعاد اللي تختاره، لو لسه في حاجة متعملتش النهارده (حفظ، مراجعة، ورد، طاعات…) هيوصلك تذكير واحد بيلم كل حاجة — حتى لو البرنامج مقفول. ولو كله خلص، مش هيضايقك.</p>
        <p class="text-xs text-muted">الصوت: جوه البرنامج بتسمع نغمة «خُطا» المميزة. برّه البرنامج الموبايل بيستخدم صوت التنبيهات بتاعه (المتصفحات مش بتسمح بصوت مخصوص)، مع اهتزاز مميز. على الآيفون: لازم تضيف البرنامج للشاشة الرئيسية الأول (iOS 16.4 أو أحدث).</p>
        <button type="button" x-show="st !== 'on'" class="w-full min-h-[52px] rounded-btn bg-deep text-on-deep font-bold"
            x-on:click="st = 'wait'; window.khotaPush.enable('{{ $vapid }}').then((ok) => { st = ok ? 'on' : 'denied'; if (ok) { $wire.set('p.on', true); $wire.save() } })">فعّل التذكير على الجهاز ده</button>
        <div x-show="st === 'on'" x-cloak class="font-bold text-green">التذكير شغال على الجهاز ده ✓</div>
        <div x-show="st === 'denied'" x-cloak class="font-bold text-red">الموبايل رفض الإذن — افتح إعدادات المتصفح ← الإشعارات ← اسمح لـ test.khota.app. التذكير هيفضل يظهر في الجرس جوه البرنامج.</div>
    </div>

    <form wire:submit="save" class="bg-surface rounded-card border border-line p-4 space-y-4">
        <label class="flex items-center justify-between min-h-[48px]"><span class="font-bold">التذكير شغال</span>
            <input type="checkbox" wire:model="p.on" class="w-6 h-6"></label>
        <div>
            <div class="text-sm font-bold mb-1">فكّرني بإيه؟</div>
            <div class="grid grid-cols-2 gap-1">
                @foreach ($types as $k => $l)
                    <label class="flex items-center min-h-[44px] text-sm"><input type="checkbox" wire:model="p.types.{{ $k }}" class="w-5 h-5 ml-2">{{ $l }}</label>
                @endforeach
            </div>
        </div>
        <div>
            <div class="text-sm font-bold mb-1">إمتى؟ (لحد ٣ مواعيد في اليوم)</div>
            @foreach ($p['times'] as $i => $t)
                <div class="flex items-center mb-1" wire:key="rt-{{ $i }}"><input type="time" wire:model="p.times.{{ $i }}" class="min-h-[48px] rounded-btn border border-pill-line px-2" dir="ltr">
                    @if (count($p['times']) > 1)<button type="button" wire:click="removeTime({{ $i }})" class="mr-2 min-h-[44px] px-2 text-red text-sm font-bold">شيل</button>@endif</div>
            @endforeach
            @if (count($p['times']) < 3)<button type="button" wire:click="addTime" class="min-h-[44px] text-accent text-sm font-bold">+ معاد تاني</button>@endif
            <x-field-error name="p.times.0" />
        </div>
        <div class="grid grid-cols-2 gap-2">
            <label class="text-sm font-bold">هدوء من<input type="time" wire:model="p.quiet.0" class="w-full min-h-[48px] rounded-btn border border-pill-line px-2 mt-1" dir="ltr"></label>
            <label class="text-sm font-bold">لحد<input type="time" wire:model="p.quiet.1" class="w-full min-h-[48px] rounded-btn border border-pill-line px-2 mt-1" dir="ltr"></label>
        </div>
        <label class="block text-sm font-bold">أقصى عدد في اليوم<input type="number" min="1" max="6" wire:model="p.max" class="w-24 min-h-[48px] rounded-btn border border-pill-line px-2 mt-1 mr-2" dir="ltr"></label>
        @if ($kids->isNotEmpty())
            <div>
                <div class="text-sm font-bold mb-1">عن مين؟</div>
                @foreach ($kids as $k)
                    <label class="flex items-center min-h-[44px] text-sm"><input type="checkbox" wire:model="p.children.{{ $k->id }}" class="w-5 h-5 ml-2" @checked(($p['children'][$k->id] ?? true) !== false)>{{ $k->name }}</label>
                @endforeach
            </div>
        @endif
        <div class="flex"><x-btn type="submit" class="flex-1">حفظ</x-btn><x-btn variant="outline" class="mr-2" wire:click="test">جرّب دلوقتي</x-btn></div>
    </form>
</div>
