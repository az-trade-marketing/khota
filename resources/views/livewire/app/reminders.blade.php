<div class="space-y-3">
    <h1 class="text-xl font-bold">التذكير</h1>
    <div class="bg-mint rounded-card p-4 text-sm leading-7 space-y-2" >
        <p><b>إزاي بيشتغل؟</b> في المعاد اللي تختاره، لو لسه في حاجة متعملتش النهارده (حفظ، مراجعة، ورد، طاعات…) هيوصلك تذكير واحد بيلم كل حاجة — حتى لو البرنامج مقفول. ولو كله خلص، مش هيضايقك.</p>
        <p class="text-xs text-muted">الصوت: جوه البرنامج بتسمع نغمة «خُطا» المميزة. برّه البرنامج الموبايل بيستخدم صوت التنبيهات بتاعه (المتصفحات مش بتسمح بصوت مخصوص)، مع اهتزاز مميز. على الآيفون: لازم تضيف البرنامج للشاشة الرئيسية الأول (iOS 16.4 أو أحدث).</p>
        {{-- UPDATE-05 W0: per-DEVICE status (not per account) — the button always appears when THIS phone is not subscribed --}}
        <div wire:ignore x-data="{ s: null, busy: false, res: null,
                load() { window.khotaPush.status().then((x) => this.s = x) },
                done(r) { this.busy = false; this.res = r; this.load(); if (r.ok) { $wire.set('p.on', true); $wire.save() } },
                on() { this.busy = true; this.res = null; window.khotaPush.enable('{{ $vapid }}').then((r) => this.done(r)) },
                renew() { this.busy = true; this.res = null; window.khotaPush.renew('{{ $vapid }}').then((r) => this.done(r)) } }" x-init="setTimeout(() => load(), 0)">
            <button type="button" x-show="s && !s.sub && s.perm !== 'denied' && !s.reason" class="w-full min-h-[52px] rounded-btn bg-deep text-on-deep font-bold disabled:opacity-60" :disabled="busy" x-on:click="on()">فعّل التذكير على الجهاز ده</button>
            <div x-show="s && s.sub" x-cloak class="font-bold text-green">التذكير شغال على الجهاز ده ✓</div>
            <div x-show="(s && s.perm === 'denied') || (res && res.reason === 'denied')" x-cloak class="bg-surface rounded-btn p-3 text-ink">
                <b class="text-red">الإشعارات مقفولة للموقع ده على الموبايل.</b>
                <ol class="list-decimal pr-5 mt-1 leading-7"><li>دوس على 🔒 (أو ⓘ) جنب العنوان فوق</li><li>«الأذونات» أو «إعدادات الموقع»</li><li>«الإشعارات» ← «سماح»</li><li>ارجع هنا ودوس «فعّل» تاني</li></ol>
                <div class="text-xs text-muted mt-1">لو ظهر جرس صغير عليه شرطة في شريط العنوان، دوس عليه واختار «سماح».</div>
            </div>
            <div x-show="(s && s.reason === 'ios-not-installed') || (res && res.reason === 'ios-not-installed')" x-cloak class="bg-surface rounded-btn p-3 text-ink">على الآيفون التذكير بيشتغل بس لما «خُطا» يبقى على الشاشة الرئيسية: Share ⬆ ← «إضافة إلى الشاشة الرئيسية» ← افتحه من الأيقونة ← فعّل من هنا (iOS 16.4 أو أحدث).</div>
            <div x-show="(s && s.reason === 'unsupported') || (res && res.reason === 'unsupported')" x-cloak class="text-red font-bold">المتصفح ده مش بيدعم الإشعارات — جرّب Chrome، والتذكير هيفضل يظهر في الجرس جوه البرنامج.</div>
            <div x-show="res && res.reason === 'dismissed'" x-cloak class="text-gold-ink font-bold">قفلت رسالة الإذن من غير ما تختار — دوس «فعّل» تاني واختار «سماح».</div>
            <div x-show="res && (res.reason === 'subscribe' || res.reason === 'server')" x-cloak class="text-red font-bold">محصلش اشتراك (<span x-text="res && res.detail"></span>) — دوس «اعمل اشتراك من جديد».</div>

            <details class="mt-2 bg-surface rounded-btn p-3 text-ink" open>
                <summary class="font-bold cursor-pointer">حالة التذكير على الجهاز ده</summary>
                <ul class="mt-2 space-y-1 text-[14px]" x-show="s">
                    <li>تشغيل في الخلفية (Service Worker): <b x-text="s && s.sw ? '✓ شغال' : '✗ مش شغال'"></b></li>
                    <li>إذن الإشعارات: <b x-text="s ? ({ granted: 'مسموح', denied: 'ممنوع', default: 'لسه متسألش', unsupported: 'مش مدعوم' })[s.perm] : ''"></b></li>
                    <li>مشترك: <b x-text="s && s.sub ? '✓' : '✗'"></b></li>
                    <li>آخر تذكير وصل: <b x-text="s && s.last ? new Date(s.last).toLocaleString('ar-EG') : 'لسه'"></b></li>
                </ul>
                <div class="flex flex-wrap -m-1 mt-2">
                    <button type="button" class="m-1 min-h-[44px] px-3 rounded-btn bg-deep text-on-deep font-bold text-sm" :disabled="busy" x-on:click="on()">فعّل</button>
                    <button type="button" class="m-1 min-h-[44px] px-3 rounded-btn border border-accent text-accent font-bold text-sm" wire:click="test">جرّب دلوقتي</button>
                    <button type="button" class="m-1 min-h-[44px] px-3 rounded-btn border border-pill-line font-bold text-sm" :disabled="busy" x-on:click="renew()">اعمل اشتراك من جديد</button>
                </div>
            </details>
        </div>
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
