
<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(\App\Services\Audio\Audio::available()): ?>
<div x-data x-cloak x-effect="document.body.style.paddingBottom = $store.player.on ? '56px' : ''">
    <div x-show="$store.player.on" class="bg-deep text-on-deep h-14 px-2 flex items-center fixed bottom-[70px] left-0 right-0 z-30 max-w-[640px] mx-auto" role="region" aria-label="المشغل">
        <button type="button" class="w-11 h-11 flex items-center justify-center rounded-full bg-surface bg-opacity-10" x-on:click="$store.player.toggle()" :aria-label="$store.player.failed ? 'حاول تاني' : ($store.player.playing ? 'إيقاف مؤقت' : 'تشغيل')">
            <svg x-show="$store.player.failed" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M20 12a8 8 0 1 1-2.3-5.7M20 4v5h-5"/></svg>
            <svg x-show="!$store.player.failed && !$store.player.playing" width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 4l12 8-12 8z"/></svg>
            <svg x-show="!$store.player.failed && $store.player.playing" width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6 4h4v16H6zM14 4h4v16h-4z"/></svg>
        </button>
        <button type="button" class="w-10 h-11 mr-1 flex items-center justify-center" x-on:click="$store.player.prev()" aria-label="الآية اللي فاتت"><svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6 5h2v14H6zM9 12l10-7v14z" transform="rotate(180 12 12)"/></svg></button>
        <button type="button" class="w-10 h-11 flex items-center justify-center" x-on:click="$store.player.next()" aria-label="الآية الجاية"><svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6 5h2v14H6zM9 12l10-7v14z"/></svg></button>
        <div class="flex-1 min-w-0 mr-1 leading-4" x-on:click="$store.player.open = true">
            <div class="text-[13px] font-bold truncate" x-text="$store.player.err || $store.player.label()"></div>
            <div class="text-[11px] text-head-sub truncate"><span x-text="$store.player.reciterName()"></span><span x-show="$store.player.loading" x-text="' · جاري التحميل…'"></span><span x-show="$store.player.wait > 0" x-text="' · ردّد… ' + $store.player.ar($store.player.wait)"></span></div>
        </div>
        <button type="button" x-show="$store.player.failed" class="h-9 px-2 rounded-btn bg-gold text-on-gold text-xs font-bold" x-on:click="$store.player.retry()">حاول تاني</button>
        <button type="button" class="w-10 h-11 flex items-center justify-center" x-on:click="$store.player.open = !$store.player.open" aria-label="إعدادات كرّر واحفظ"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M6 15l6-6 6 6"/></svg></button>
        <button type="button" class="w-10 h-11 flex items-center justify-center" x-on:click="$store.player.close()" aria-label="قفل المشغل"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
    </div>
    <div x-show="$store.player.open && $store.player.on" class="fixed top-0 bottom-0 left-0 right-0 z-40 bg-ink bg-opacity-30" x-on:click="$store.player.open = false"></div>
    <div x-show="$store.player.open && $store.player.on" role="dialog" aria-modal="true" aria-label="كرّر واحفظ" class="fixed bottom-0 left-0 right-0 z-50 bg-surface rounded-t-2xl p-4 max-w-[640px] mx-auto max-h-[80vh] overflow-y-auto space-y-3 text-ink">
        <div class="flex justify-between items-center"><strong>كرّر واحفظ</strong><button type="button" class="w-11 h-11 text-muted" x-on:click="$store.player.open = false" aria-label="إغلاق">✕</button></div>
        <?php ($pill = "m-[3px] min-h-[40px] px-3 rounded-full text-[13px] font-bold border-[1.5px]"); ?>
        <template x-for="row in [['each','كرّر كل آية',[1,2,3,5,10,20,0]],['range','كرّر المدى كله',[1,2,3,5,10,20,0]],['pause','وقفة للترديد',[0,0.5,1,1.5,2]],['speed','السرعة',[0.75,1,1.25]],['sleep','إيقاف بعد (دقيقة)',[0,10,20,30]]]" :key="row[0]">
            <div><div class="text-xs text-muted mb-1" x-text="row[1]"></div>
                <div class="flex flex-wrap -m-[3px]">
                    <template x-for="v in row[2]" :key="v">
                        <button type="button" class="<?php echo e($pill); ?>" :class="$store.player.s[row[0]] === v ? 'bg-deep border-deep text-on-deep' : 'bg-surface border-pill-line'" x-on:click="$store.player.set(row[0], v)"
                                x-text="row[0] === 'pause' ? (v === 0 ? 'بدون' : $store.player.ar(v) + '×') : (row[0] === 'speed' ? $store.player.ar(v) + '×' : (v === 0 ? (row[0] === 'sleep' ? 'لا' : '∞') : $store.player.ar(v)))"></button>
                    </template>
                </div>
            </div>
        </template>
        <div class="flex flex-wrap -m-[3px]">
            <button type="button" class="<?php echo e($pill); ?>" :class="$store.player.s.cumulative ? 'bg-deep border-deep text-on-deep' : 'bg-surface border-pill-line'" x-on:click="$store.player.set('cumulative', !$store.player.s.cumulative)">تراكمي</button>
            <button type="button" class="<?php echo e($pill); ?>" :class="$store.player.s.hide ? 'bg-deep border-deep text-on-deep' : 'bg-surface border-pill-line'" x-on:click="$store.player.set('hide', !$store.player.s.hide)">اختبر نفسك</button>
        </div>
        <div x-show="$store.player.m && $store.player.m.reciters.length > 1">
            <div class="text-xs text-muted mb-1">القارئ</div>
            <div class="flex flex-wrap -m-[3px]">
                <template x-for="r in ($store.player.m ? $store.player.m.reciters : [])" :key="r[0]">
                    <button type="button" class="<?php echo e($pill); ?>" :disabled="!r[3]" :class="($store.player.reciterSlug === r[0] ? 'bg-deep border-deep text-on-deep' : 'bg-surface border-pill-line') + (r[3] ? '' : ' opacity-50')" x-on:click="$store.player.reciter(r[0])"
                            x-text="r[1] + (r[3] ? (r[2] ? '' : ' (بدون تعليم الكلمات)') : ' — جاري التجهيز ' + $store.player.ar(r[4]) + '٪')"></button>
                </template>
            </div>
        </div>
    </div>
</div>
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
<?php /**PATH /home/test.khota.app/app/resources/views/components/player.blade.php ENDPATH**/ ?>