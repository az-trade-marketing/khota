<?php
    $sl = ['on_track' => ['ماشي في معاده', 'bg-mint text-accent'], 'at_risk' => ['محتاج يسرّع شوية', 'bg-gold-soft text-gold-ink'], 'behind' => ['متأخر', 'bg-red-soft text-red'], 'done' => ['خلص الهدف 🎉', 'bg-mint text-accent']];
    $range = fn ($it) => ($it['from'] === $it['to'] && ($it['wf'] ?? 1) > 1 ? 'آية '.ar($it['from']).' (كلمة '.ar($it['wf']).'–'.ar($it['wt']).')' : ($it['from'] === $it['to'] ? 'آية '.ar($it['from']) : 'الآيات '.ar($it['from']).'–'.ar($it['to'])));
?>
<div class="space-y-3.5">
    <div class="flex justify-between items-baseline"><h1 class="m-0 text-xl font-bold">الهدف وخطة اليوم</h1><span class="text-[13px] text-muted"><?php echo e(\App\Support\Ar::date(now(), true)); ?></span></div>

    
    <div class="bg-deep text-on-deep rounded-2xl p-4 space-y-2">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($goal): ?>
            <div class="flex items-center justify-between">
                <div><div class="text-xs text-head-sub">الهدف</div><div class="text-lg font-bold"><?php echo e($goal->title); ?></div></div>
                <?php ($st = $sl[$f['status'] ?? ''] ?? ['لسه بدري نتوقع', 'bg-surface bg-opacity-10 text-on-deep']); ?>
                <span class="text-xs font-bold rounded-full px-2.5 py-1 <?php echo e($st[1]); ?>"><?php echo e($st[0]); ?></span>
            </div>
            <?php ($done = $f['total'] ? (int) round(($f['total'] - $f['remaining']) / $f['total'] * 100) : 0); ?>
            <div class="h-2 bg-surface bg-opacity-20 rounded overflow-hidden"><div class="h-2 bg-gold" style="width: <?php echo e($done); ?>%"></div></div>
            <div class="grid grid-cols-3 gap-2 text-center text-xs">
                <div><div class="text-lg font-bold"><?php echo e(ar($f['remaining'])); ?></div><div class="text-head-sub">آية باقية</div></div>
                <div><div class="text-lg font-bold"><?php echo e(ar($f['daily_pace'])); ?></div><div class="text-head-sub">آية في اليوم (≈ <?php echo e(\App\Support\Ar::num($f['pages_per_day'])); ?> صفحة)</div></div>
                <div><div class="text-lg font-bold"><?php echo e(\App\Support\Ar::date($goal->due_date)); ?></div><div class="text-head-sub">الميعاد</div></div>
            </div>
            <div class="text-[13px] text-head-sub leading-6">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($f['actual_pace'] === null): ?> لسه بدري نتوقع — محتاجين أسبوع تسميع على الأقل.
                <?php elseif($f['forecast_date']): ?> بالسرعة الحالية (<?php echo e(\App\Support\Ar::num($f['actual_pace'], 1)); ?> آية في اليوم) هيخلص يوم <?php echo e(\App\Support\Ar::date(\Illuminate\Support\Carbon::parse($f['forecast_date']))); ?>.
                <?php else: ?> بالسرعة الحالية مش هيلحق — محتاج يحفظ جديد كل يوم. <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </div>
        <?php else: ?>
            <div class="text-sm">لسه مفيش هدف لـ<?php echo e($child->name); ?>.</div>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('setGoal', $child)): ?><button type="button" x-on:click="Livewire.dispatch('open-goal', { child: <?php echo e($child->id); ?> })" class="min-h-[48px] px-4 rounded-btn bg-gold text-on-gold text-[15px] font-bold"><?php echo e($goal && $goal->status === 'active' ? 'عدّل الهدف' : 'حدد هدف'); ?></button><?php endif; ?>
    </div>

    
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = [['new', 'حفظ جديد', 'bg-green'], ['near', 'ربط (مراجعة قريبة)', 'bg-gold'], ['far', 'مراجعة بعيدة — الأضعف', 'bg-red']]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$k, $label, $sw]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="bg-surface rounded-card p-3.5 space-y-2">
            <div class="flex items-center"><span class="w-3 h-3 rounded-[3px] ml-2 <?php echo e($sw); ?>"></span><strong class="text-[15px] flex-1"><?php echo e($label); ?></strong>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($k === 'new' && $plan['new']): ?><span class="text-xs text-muted"><?php echo e(ar($plan['new']['ayat'])); ?> آية · <?php echo e(ar($plan['new']['pages'])); ?> صفحة</span><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?></div>
            <?php ($items = $k === 'new' ? ($plan['new'] ? [$plan['new']] : []) : $plan[$k]); ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $it): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <div class="flex items-center border border-line rounded-tile p-2">
                    <a href="<?php echo e(route('app.mushaf', [$child, 'surah' => $it['surah']])); ?>" class="flex-1 min-w-0">
                        <div class="font-bold">سورة <?php echo e($it['name']); ?></div>
                        <div class="text-xs text-muted"><?php echo e($range($it)); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(isset($it['s']) && $it['s'] !== null): ?> · قوة <?php echo e(ar((int) round($it['s'] * 100))); ?>٪<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?></div>
                    </a>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($k === 'new' && \App\Services\Audio\Audio::available()): ?>
                        <button type="button" class="min-h-[40px] px-2 rounded-btn border border-accent text-accent text-xs font-bold mr-2"
                                x-on:click="$dispatch('khota-play', { surah: <?php echo e($it['surah']); ?>, from: <?php echo e($it['from']); ?>, to: <?php echo e($it['to']); ?>, child: <?php echo e($child->id); ?>, preset: { each: 5, pause: 1 } })">اسمع وردّد</button>
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($canTeach): ?>
                        <a href="<?php echo e(route('app.tasmee', [$child, 'surah' => $it['surah'], 'from' => $it['from'], 'to' => $it['to'], 'kind' => ['new' => 'new', 'near' => 'near_review', 'far' => 'far_review'][$k]])); ?>"
                           class="min-h-[40px] px-3 flex items-center rounded-btn bg-deep text-on-deep text-sm font-bold mr-2">سمّع</a>
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <div class="text-sm text-muted"><?php echo e($k === 'new' ? 'خلص الحفظ في الاتجاه ده 🎉' : 'مفيش النهارده.'); ?></div>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
 <?php
$__split = function ($name, $params = []) {
    return [$name, $params];
};
[$__name, $__params] = $__split('app.listening-tasks', ['child' => $child]);

$__key = 'lt-'.$child->id;

$__key ??= \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::generateKey('lw-1083497596-0', $__key);

$__html = app('livewire')->mount($__name, $__params, $__key);

echo $__html;

unset($__html);
unset($__key);
unset($__name);
unset($__params);
unset($__split);
if (isset($__slots)) unset($__slots);
?>
    <button type="button" wire:click="refreshPlan" class="text-sm text-accent font-bold min-h-[44px]">تحديث الخطة</button>
    <div class="text-xs text-muted">الاتجاه: <?php echo e($plan['direction'] === 'forward' ? 'من الفاتحة للأمام' : 'من الناس للبقرة'); ?> · الخطة بتتحسب كل يوم الساعة ٣ الفجر.</div>

</div>
<?php /**PATH /home/test.khota.app/app/resources/views/livewire/app/plan.blade.php ENDPATH**/ ?>