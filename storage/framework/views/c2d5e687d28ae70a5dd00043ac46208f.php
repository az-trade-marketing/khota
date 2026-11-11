<?php ($first = explode(' ', $c->name)[0]); ?>
<div class="space-y-4">
    <div class="flex justify-between items-center">
        <div class="flex flex-col"><h1 class="m-0 text-2xl font-bold">بستان <?php echo e($first); ?></h1><span class="text-sm text-garden-ink">كل سورة حفظتها شجرة بتكبر</span></div>
        <div class="bg-surface rounded-card px-3 py-2 flex flex-col items-center"><span class="text-xl font-bold text-ornament"><?php echo e(ar($streak)); ?></span><span class="text-[11px] text-muted">يوم متواصل</span></div>
    </div>

    <div class="bg-surface rounded-2xl p-3.5 text-sm leading-[1.7]">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($thisWeek > $lastWeek && $thisWeek > 0): ?>
            <strong class="text-green">أحسن من الأسبوع اللي فات!</strong> حفظت <?php echo e(\App\Support\Ar::num($thisWeek, 1)); ?> صفحة بدل <?php echo e(\App\Support\Ar::num($lastWeek, 1)); ?>.
        <?php elseif($thisWeek > 0): ?>
            <strong class="text-green">شاطر!</strong> حفظت <?php echo e(\App\Support\Ar::num($thisWeek, 1)); ?> صفحة الأسبوع ده — كمّل.
        <?php else: ?>
            <strong class="text-green">يلا نبدأ الأسبوع!</strong> كل آية بتحفظها بتكبّر شجرة.
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($thirsty): ?> شجرة <strong><?php echo e($thirsty['name']); ?></strong> عطشانة — راجعها النهارده عشان ترجع خضرا.<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </div>

    <?php
$__split = function ($name, $params = []) {
    return [$name, $params];
};
[$__name, $__params] = $__split('app.deeds-checklist', ['childId' => $c->id,'mode' => 'kid']);

$__key = 'deeds-'.$c->id;

$__key ??= \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::generateKey('lw-3211480994-0', $__key);

$__html = app('livewire')->mount($__name, $__params, $__key);

echo $__html;

unset($__html);
unset($__key);
unset($__name);
unset($__params);
unset($__split);
if (isset($__slots)) unset($__slots);
?>

    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $tasks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php ($pct = $t->repeat_range ? min(100, (int) round($t->done_repeats / $t->repeat_range * 100)) : 0); ?>
        <div class="bg-surface rounded-2xl p-3.5 flex items-center">
            <svg width="44" height="44" viewBox="0 0 36 36" class="ml-3 flex-shrink-0" aria-hidden="true"><circle cx="18" cy="18" r="15" fill="none" stroke="#E3F0E8" stroke-width="5"/><circle cx="18" cy="18" r="15" fill="none" stroke="#1E6B47" stroke-width="5" stroke-dasharray="<?php echo e(round(94.2 * $pct / 100, 1)); ?> 94.2" transform="rotate(-90 18 18)"/></svg>
            <div class="flex-1"><div class="font-bold">ورد استماع: <?php echo e(app(\App\Services\Quran\QuranRepo::class)->name($t->surah_no)); ?> <?php echo e(ar($t->ayah_from)); ?>–<?php echo e(ar($t->ayah_to)); ?></div><div class="text-xs text-muted"><?php echo e(ar($t->done_repeats)); ?> من <?php echo e(ar($t->repeat_range)); ?> مرات</div></div>
            <button type="button" class="min-h-[44px] px-3 rounded-btn bg-green text-white font-bold text-sm"
                    x-on:click="$dispatch('khota-play', { surah: <?php echo e($t->surah_no); ?>, from: <?php echo e($t->ayah_from); ?>, to: <?php echo e($t->ayah_to); ?>, task: <?php echo e($t->id); ?>, reciter: <?php echo \Illuminate\Support\Js::from($t->reciter?->slug)->toHtml() ?>, preset: { each: <?php echo e($t->repeat_each); ?>, range: <?php echo e($t->repeat_range); ?>, pause: 1 } })">▶ اسمع</button>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

    <div class="grid grid-cols-3 gap-2.5">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $trees; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <?php ($s = $t['s']); ?>
            <?php ($growing = $s < 0.2); ?>
            <?php ($leaf = $s >= 0.75 ? '#2E8B57' : ($s >= 0.5 ? '#9BBF5A' : '#C9A85C')); ?>
            <?php ($r = $growing ? 9 : 12 + (int) round($s * 8)); ?>
            <div class="rounded-2xl pt-2.5 px-1.5 pb-2 flex flex-col items-center <?php echo e($s < 0.5 && ! $growing ? 'bg-gold-soft' : 'bg-surface'); ?>">
                <svg width="72" height="80" viewBox="0 0 72 80" aria-hidden="true">
                    <rect x="33" y="44" width="6" height="30" rx="3" fill="#8B5E3C"/>
                    <circle cx="36" cy="<?php echo e(34 - (int) round($s * 6)); ?>" r="<?php echo e($r); ?>" fill="<?php echo e($leaf); ?>"/>
                    <circle cx="24" cy="<?php echo e(42 - (int) round($s * 4)); ?>" r="<?php echo e((int) round($r * 0.65)); ?>" fill="<?php echo e($leaf); ?>"/>
                    <circle cx="48" cy="<?php echo e(42 - (int) round($s * 4)); ?>" r="<?php echo e((int) round($r * 0.65)); ?>" fill="<?php echo e($leaf); ?>"/>
                    <ellipse cx="36" cy="76" rx="22" ry="4" fill="#C9DCC0"/>
                </svg>
                <span class="text-[15px] font-bold"><?php echo e($t['name']); ?></span>
                <span class="text-[11px] <?php echo e($s < 0.5 && ! $growing ? 'text-gold-ink' : 'text-garden-ink'); ?>"><?php echo e($growing ? 'لسه بتتزرع' : ($s >= 0.75 ? 'شجرة قوية' : ($s >= 0.5 ? 'محتاجة مية' : 'عطشانة!'))); ?></span>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <div class="col-span-3 bg-surface rounded-2xl p-4 text-sm text-center">أول سورة تحفظها هتبقى أول شجرة في بستانك 🌱</div>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </div>

    <div class="flex flex-col">
        <span class="text-[15px] font-bold mb-2">أوسمتك</span>
        <div class="grid grid-cols-3 gap-2.5">
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $badges; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php ($on = isset($earned[$b->id])); ?>
                <div class="rounded-card p-2.5 flex flex-col items-center <?php echo e($on ? 'bg-surface' : 'bg-track'); ?>">
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(! $on): ?><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#8C948F" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                    <?php elseif($b->icon === 'flame'): ?><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#1E6B47" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2c3 4 5 7 5 10a5 5 0 0 1-10 0c0-3 2-6 5-10z"/></svg>
                    <?php else: ?><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#B7862B" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="9" r="6"/><path d="M9 14l-2 7 5-3 5 3-2-7"/></svg><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    <span class="text-xs font-bold text-center mt-1 <?php echo e($on ? '' : 'text-muted'); ?>"><?php echo e($b->name_ar); ?></span>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </div>
    </div>
</div>
<?php /**PATH /home/test.khota.app/app/resources/views/livewire/kid/garden.blade.php ENDPATH**/ ?>