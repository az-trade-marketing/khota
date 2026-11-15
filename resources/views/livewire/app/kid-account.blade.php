{{-- UPDATE-08 W4 «حساب للطفل»: username + PIN, or a QR to show / print. Privacy: no external links, the child sees only his own things. --}}
<div class="space-y-4 max-w-xl mx-auto">
    <style>@media print { body * { visibility: hidden !important } #kid-card, #kid-card * { visibility: visible !important } #kid-card { position: absolute; top: 0; right: 0; left: 0; border: 0 } }</style>
    <div>
        <h1 class="text-[24px] font-bold">حساب لـ{{ $first }}</h1>
        <p class="text-sm text-muted leading-6">{{ $first }} يدخل من موبايل أو تابلت من غير رقم موبايل: باسم دخول + رمز ٤ أرقام، أو يصوّر الكود. الجهاز بيفضل داخل لحد ما تقفله إنت.</p>
    </div>

    @if (! $c->kid_account)
        <section class="bg-surface rounded-card border border-line p-4 space-y-3">
            <ul class="text-[15px] leading-7 list-disc pr-5">
                <li>يشوف خطة النهارده، ويفتح المصحف و«كرّر واحفظ».</li>
                <li>يسمّع بصوته — التسجيل بيوصلك إنت تسمعه وتحط الدرجة.</li>
                <li>يعلّم «حفظت ✓»{{ $needConfirm ? ' — وإنت تأكّدها عشان تتحسب' : '' }}، ويسجّل طاعاته، ويشوف أوسمته.</li>
                <li>مش بيقدر يغيّر الخطة ولا الهدف ولا التقسيم ولا الدرجات. ومفيش أي لينكات برّه «خُطى».</li>
            </ul>
            <button type="button" wire:click="enable" class="w-full min-h-[56px] rounded-btn bg-deep text-on-deep text-[18px] font-bold">افتح حساب لـ{{ $first }}</button>
        </section>
    @else
        <section id="kid-card" class="bg-surface rounded-card border border-line p-4 space-y-3 text-center">
            <div class="font-bold text-[18px]">دخول {{ $first }} على «خُطى»</div>
            @if ($qr)
                <div class="inline-block bg-white p-2 rounded-btn" aria-label="كود الدخول">{!! $qr !!}</div>
                <div class="text-[14px] text-muted">صوّر الكود بكاميرا الموبايل، أو افتح <b dir="ltr">{{ parse_url(config('app.url'), PHP_URL_HOST) }}/kid</b></div>
            @else
                <div class="text-[14px] text-muted">الدخول بالكود مقفول.</div>
            @endif
            <div class="text-[16px]">اسم الدخول: <b dir="ltr" class="text-[20px]">{{ $c->kid_username }}</b></div>
            @if ($shownPin)
                <div class="text-[16px]">الرمز: <b dir="ltr" class="text-[24px] tracking-[0.3em]">{{ $shownPin }}</b></div>
                <div class="text-[12px] text-gold-ink print:hidden">الرمز بيظهر دلوقتي بس — اكتبه أو اطبع الكارت ده.</div>
            @endif
        </section>

        <div class="grid grid-cols-2 gap-2">
            @if ($qr)<button type="button" x-on:click="window.print()" class="min-h-[52px] rounded-btn bg-deep text-on-deep font-bold">🖨 اطبع الكارت</button>@endif
            <div x-data="{ ask: false }" class="{{ $qr ? '' : 'col-span-2' }}">
                <button type="button" x-show="!ask" x-on:click="ask = true" class="w-full min-h-[52px] rounded-btn border border-pill-line font-bold">{{ $qr ? 'غيّر الكود' : 'اعمل كود' }}</button>
                <div x-show="ask" x-cloak class="flex space-x-1 space-x-reverse"><button type="button" wire:click="rotateQr" x-on:click="ask = false" class="flex-1 min-h-[52px] rounded-btn bg-gold text-on-gold font-bold text-sm">أيوه{{ $qr ? '، الأجهزة اللي دخلت بيه هتخرج' : '' }}</button><button type="button" x-on:click="ask = false" class="min-h-[52px] px-3 rounded-btn border border-pill-line text-sm">لأ</button></div>
            </div>
        </div>

        <section class="bg-surface rounded-card border border-line p-4 space-y-3">
            <h2 class="font-bold">اسم الدخول والرمز</h2>
            <form wire:submit="saveUsername" class="flex items-end space-x-2 space-x-reverse">
                <div class="flex-1"><label for="ku" class="block text-sm font-bold mb-1">اسم الدخول</label>
                    <input id="ku" wire:model="username" dir="ltr" autocomplete="off" autocapitalize="none" class="w-full min-h-[48px] rounded-btn border border-pill-line px-3"></div>
                <button class="min-h-[48px] px-4 rounded-btn border border-accent text-accent font-bold">احفظ</button>
            </form>
            <x-field-error name="username" />
            <form wire:submit="newPin" class="flex items-end space-x-2 space-x-reverse">
                <div class="flex-1"><label for="kp" class="block text-sm font-bold mb-1">رمز جديد (سيبه فاضي ونختار إحنا)</label>
                    <input id="kp" wire:model="pin" inputmode="numeric" maxlength="4" dir="ltr" autocomplete="off" class="w-full min-h-[48px] rounded-btn border border-pill-line px-3 tracking-[0.4em] text-center"></div>
                <button class="min-h-[48px] px-4 rounded-btn border border-accent text-accent font-bold">غيّر الرمز</button>
            </form>
            <x-field-error name="pin" />
            <p class="text-[12px] text-muted">تغيير الرمز بيخرّج {{ $first }} من أي جهاز كان داخل عليه.</p>
        </section>

        <section class="bg-surface rounded-card border border-line p-4 space-y-2" x-data="{ ask: false }">
            <h2 class="font-bold">اقفل الحساب</h2>
            <p class="text-[13px] text-muted">الكود يقف، وأي جهاز داخل بيه يخرج. حفظه وتسميعه كله بيفضل زي ما هو.</p>
            @if ($qr)<button type="button" wire:click="revokeQr" class="min-h-[44px] px-4 rounded-btn border border-pill-line text-sm font-bold">اقفل الكود بس</button>@endif
            <button type="button" x-show="!ask" x-on:click="ask = true" class="min-h-[44px] px-4 rounded-btn border border-red text-red text-sm font-bold">اقفل حساب {{ $first }}</button>
            <div x-show="ask" x-cloak class="flex space-x-2 space-x-reverse"><button type="button" wire:click="disable" class="min-h-[44px] px-4 rounded-btn bg-red text-white text-sm font-bold">أيوه، اقفله</button><button type="button" x-on:click="ask = false" class="min-h-[44px] px-4 rounded-btn border border-pill-line text-sm">لأ</button></div>
        </section>
    @endif
</div>
