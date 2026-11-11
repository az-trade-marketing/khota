<?php $__env->startPush('head'); ?>
    <?php echo app('Illuminate\Foundation\Vite')(['resources/js/tasmee.js']); ?>
<?php $__env->stopPush(); ?>
<?php $__env->startSection('content'); ?>
<script type="application/json" id="tasmee-cfg"><?php echo json_encode($cfg, 15, 512) ?></script>
<div class="space-y-3.5" x-data="khotaTasmee(JSON.parse(document.getElementById('tasmee-cfg').textContent))">
    <div class="flex justify-between items-center">
        <div class="flex flex-col">
            <h1 class="m-0 text-xl font-bold">تسميع: سورة <?php echo e($name); ?></h1>
            <span class="text-[13px] text-muted">اضغط الآية ثم نوع الخطأ · اضغط مطوّل للكلمات</span>
        </div>
        <div class="flex flex-col items-center text-white rounded-card px-3 py-2 min-w-[64px]" :style="'background:' + badge()" role="status" aria-live="polite">
            <span class="text-[22px] font-bold leading-7" x-text="ar(score())"></span>
            <span class="text-[11px]" x-text="grade(score())"></span>
            <span class="text-[10px]" x-show="adj !== 0" x-cloak x-text="'آلي ' + ar(auto())"></span>
        </div>
    </div>

    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($recordingUrl): ?>
        <div class="bg-surface rounded-btn p-2.5 space-y-1 sticky top-[84px] z-10 border border-gold">
            <div class="text-sm font-bold">تسجيل من البيت — اسمع واضغط الأخطاء زي العادة</div>
            <audio src="<?php echo e($recordingUrl); ?>" controls preload="metadata" class="w-full"></audio>
        </div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

    
    <form method="GET" action="<?php echo e(route('app.tasmee', $child)); ?>" class="bg-surface rounded-btn p-2.5 space-y-2">
        <div class="flex items-center">
            <select name="surah" aria-label="السورة" class="flex-1 min-h-[44px] rounded-btn border border-pill-line bg-surface px-2 text-sm" onchange="this.form.from.value=1;this.form.to.value='';this.form.submit()">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $surahs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($s['n']); ?>" <?php if($s['n'] === $surah): echo 'selected'; endif; ?>><?php echo e(ar($s['n'])); ?> · <?php echo e($s['name']); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </select>
            <label class="text-xs text-muted mr-2">من</label>
            <input name="from" type="number" min="1" max="<?php echo e($count); ?>" value="<?php echo e($from); ?>" class="w-16 min-h-[44px] rounded-btn border border-pill-line px-1 mr-1 text-center" aria-label="من آية">
            <label class="text-xs text-muted mr-2">لـ</label>
            <input name="to" type="number" min="1" max="<?php echo e($count); ?>" value="<?php echo e($to); ?>" class="w-16 min-h-[44px] rounded-btn border border-pill-line px-1 mr-1 text-center" aria-label="لآية">
            <button class="min-h-[44px] px-3 mr-1 rounded-btn border border-accent text-accent text-sm font-bold">عرض</button>
        </div>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(count($segments) > 1): ?>
            <div class="flex flex-wrap -m-[3px]">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $segments->unique(fn ($g) => $g['from'].'-'.$g['to']); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $g): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <a href="<?php echo e(route('app.tasmee', [$child, 'surah' => $surah, 'from' => $g['from'], 'to' => $g['to']])); ?>"
                       class="m-[3px] min-h-[32px] px-2.5 flex items-center rounded-full text-xs font-bold border-[1.5px] <?php echo e($g['from'] === $from && $g['to'] === $to ? 'bg-deep border-deep text-on-deep' : 'bg-surface border-pill-line'); ?>"><?php echo e(ar($g['from'])); ?><?php echo e($g['from'] !== $g['to'] ? '–'.ar($g['to']) : ''); ?></a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </div>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </form>

    
    <div class="flex flex-wrap -m-[3px]">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = \App\Models\Recitation::KINDS; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <button type="button" class="m-[3px] min-h-[36px] px-3 rounded-full text-[13px] font-bold border-[1.5px]" :class="kind === '<?php echo e($k); ?>' ? 'bg-deep border-deep text-on-deep' : 'bg-surface border-pill-line'" x-on:click="kind = '<?php echo e($k); ?>'"><?php echo e($l); ?></button>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </div>

    
    <div class="bg-surface rounded-card p-2 space-y-1.5">
        <template x-for="(b, i) in cfg.blocks" :key="i">
            <div role="button" tabindex="0" class="text-right rounded-tile px-3 py-2 flex flex-col text-ink select-none"
                 :class="sel === i ? 'bg-gold-soft shadow-[inset_0_0_0_2px_#E3A53A]' : (errsOf(i).length ? 'bg-err-soft' : 'bg-surface')"
                 x-data="{ t: null, lp: false }"
                 x-on:pointerdown="lp = false; t = setTimeout(() => { lp = true; longPress(i) }, 450)"
                 x-on:pointerup="clearTimeout(t)" x-on:pointerleave="clearTimeout(t)" x-on:contextmenu.prevent
                 x-on:click="if (!lp && expanded !== i) pick(i)" x-on:keydown.enter="pick(i)">
                <span x-show="b.part" class="text-[11px] text-gold-ink font-sans font-bold" x-text="'آية ' + ar(b.a) + ' — جزء ' + ar(b.part) + ' من ' + ar(b.parts) + ' (كلمة ' + ar(b.wf) + '–' + ar(b.wt) + ')'"></span>
                <template x-if="expanded !== i">
                    <span class="font-quran text-[22px] leading-[1.8]"><span x-text="b.t"></span> <span class="text-[15px] text-ornament" x-text="'﴿' + ar(b.a) + '﴾'"></span></span>
                </template>
                <template x-if="expanded === i">
                    <span class="font-quran text-[22px] leading-[2] flex flex-wrap -m-0.5">
                        <template x-for="(w, k) in b.w" :key="k">
                            <button type="button" class="m-0.5 px-1 rounded border" x-on:click.stop="pickWord(i, k)"
                                    :class="(word === k && sel === i ? 'border-gold bg-gold-soft' : 'border-line') + (wordHas(i, k) ? ' underline decoration-2' : '')"
                                    :style="wordHas(i, k) ? 'text-decoration-color:' + wordHas(i, k).col : ''" x-text="w"></button>
                        </template>
                    </span>
                </template>
                <span class="flex flex-wrap -m-0.5 mt-0.5" x-show="errsOf(i).length">
                    <template x-for="(e, k) in errsOf(i)" :key="k">
                        <span class="m-0.5 text-xs font-bold text-white rounded-full px-2 py-0.5 font-sans" :style="'background:' + e.col" x-text="e.n + (e.w && !b.part ? ' · كلمة ' + ar(e.w) : '')"></span>
                    </template>
                </span>
            </div>
        </template>
    </div>

    
    <div class="grid grid-cols-2 gap-2">
        <template x-for="t in cfg.types" :key="t.id">
            <button type="button" class="min-h-[52px] rounded-btn text-white text-[15px] font-bold flex flex-col items-center justify-center" :style="'background:' + t.col" x-on:click="add(t)">
                <span x-text="t.n"></span><span class="text-[11px] opacity-90" x-text="'−' + ar(t.c)"></span>
            </button>
        </template>
    </div>

    
    <div class="bg-surface rounded-btn px-3 py-2.5" x-show="cfg.limit === null || cfg.limit > 0">
        <div class="flex items-center">
            <div class="flex-1 flex flex-col">
                <span class="text-sm font-bold">تعديل الدرجة</span>
                <span class="text-xs text-muted" x-text="cfg.limit === null ? 'بدون حد أقصى' : 'المحفظ أو ولي الأمر يقدر يعدّل لحد ' + ar(cfg.limit) + ' درجة'"></span>
            </div>
            <button type="button" x-on:click="step(-0.25)" aria-label="تقليل الدرجة" class="w-11 h-11 border-[1.5px] border-accent bg-surface text-accent rounded-btn text-xl font-bold">−</button>
            <span class="min-w-[68px] text-center text-sm font-bold" x-text="adjLabel()"></span>
            <button type="button" x-on:click="step(0.25)" aria-label="زيادة الدرجة" class="w-11 h-11 border-[1.5px] border-accent bg-surface text-accent rounded-btn text-xl font-bold">+</button>
        </div>
        <div x-show="adj !== 0" x-cloak class="mt-2">
            <div class="flex flex-wrap -m-[3px]">
                <template x-for="r in cfg.reasons" :key="r">
                    <button type="button" class="m-[3px] min-h-[32px] px-2.5 rounded-full text-xs font-bold border-[1.5px]" :class="reason === r ? 'bg-deep border-deep text-on-deep' : 'bg-surface border-pill-line'" x-on:click="reason = r; if (saved) adjustSaved()" x-text="r"></button>
                </template>
            </div>
            <input x-show="reason === 'أخرى'" x-model="note" x-on:change="if (saved) adjustSaved()" maxlength="255" placeholder="السبب" class="mt-2 w-full min-h-[40px] rounded-btn border border-pill-line px-3 text-sm">
            <button type="button" class="mt-1 text-xs text-muted underline" x-on:click="resetAdj()">رجّع الدرجة الآلية</button>
        </div>
    </div>

    <details class="bg-surface rounded-btn px-3 py-2"><summary class="text-sm font-bold cursor-pointer min-h-[32px]">ملاحظات</summary>
        <textarea x-model="notes" rows="2" maxlength="1000" class="mt-2 w-full rounded-btn border border-pill-line px-3 py-2 text-sm" aria-label="ملاحظات"></textarea>
    </details>

    <div class="flex" x-show="!saved">
        <button type="button" x-on:click="undo()" class="min-h-[48px] flex-1 border-[1.5px] border-accent bg-transparent text-accent rounded-btn text-[15px] font-bold">تراجع</button>
        <button type="button" x-on:click="save()" :disabled="busy" class="min-h-[48px] flex-[2] mr-2 bg-deep text-on-deep rounded-btn text-[15px] font-bold disabled:opacity-60">حفظ التسميع</button>
    </div>
    <div x-show="msg" x-cloak role="alert" class="bg-red-soft text-red rounded-btn p-3 text-sm" x-text="msg"></div>
    <div x-show="saved" x-cloak role="status" class="bg-mint text-accent rounded-btn p-3 text-sm space-y-2">
        <div x-show="!queued">اتسجل التسميع ✓ — الخريطة والتقييم اتحدثوا، وولي الأمر هيوصله التقرير.</div>
        <div x-show="queued">مفيش نت دلوقتي — التسميع اتحفظ على الموبايل، وهيتبعت أول ما النت يرجع.</div>
        <div class="flex">
            <button type="button" class="min-h-[44px] px-3 rounded-btn bg-deep text-on-deep text-sm font-bold" x-on:click="again()">تسميع جديد</button>
            <a href="<?php echo e(route('app.map', [$child, 's' => $surah])); ?>" class="min-h-[44px] px-3 mr-2 flex items-center rounded-btn border border-accent text-accent text-sm font-bold">شوف الخريطة</a>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/test.khota.app/app/resources/views/app/tasmee.blade.php ENDPATH**/ ?>