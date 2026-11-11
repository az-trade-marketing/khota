<?php
    $months = \App\Support\Ar::MONTHS;
    $pLabel = fn ($p) => $months[(int) substr($p, 5, 2) - 1].' '.\App\Support\Ar::digits(substr($p, 0, 4));
    $first = explode(' ', $child->name)[0];
?>
<div class="space-y-3.5">
    <div class="flex items-center justify-between">
        <h1 class="m-0 text-xl font-bold">التقييم الشهري</h1>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($periods->count()): ?>
            <select wire:model.live="period" class="min-h-[40px] rounded-full border-[1.5px] border-pill-line bg-surface px-2 text-[13px] font-bold" aria-label="الشهر">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $periods; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($p); ?>"><?php echo e($pLabel($p)); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </select>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </div>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(! $e): ?>
        <div class="bg-surface rounded-card p-4 text-sm text-muted">لسه مفيش تقييم للشهر ده — التقييم بيتحسب أول كل شهر.</div>
    <?php else: ?>
        <?php ($d = $e->details ?? []); ?>
        <div class="bg-deep text-on-deep rounded-2xl p-4 flex items-center">
            <div class="w-[78px] h-[78px] rounded-full flex flex-col items-center justify-center flex-shrink-0 ml-3.5" style="background: <?php echo e($e->level_color); ?>">
                <span class="text-[26px] font-bold leading-8"><?php echo e(ar($e->final_score)); ?></span><span class="text-[11px]">من ١٠٠</span>
            </div>
            <div class="flex flex-col flex-1">
                <span class="text-xs text-head-sub">المستوى حسب لائحة الدار</span>
                <span class="text-xl font-bold"><?php echo e($e->level); ?></span>
                <span class="text-[13px] text-head-sub">فئة السن <?php echo e($e->band?->name ?? '—'); ?> <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($e->locked_at): ?>· مقفول ✓<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?></span>
            </div>
        </div>

        <div class="bg-surface rounded-card p-3.5 space-y-2.5">
            <div class="flex justify-between items-baseline"><strong class="text-[15px]">مكونات الدرجة</strong><span class="text-[11px] text-muted">الأوزان تعدّلها الإدارة</span></div>
            <?php ($wsum = array_sum($e->weights ?? [])); ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = array_filter($e->weights ?? [], fn ($x) => $x > 0); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $w): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php ($score = (int) round($e->components[$k] ?? 0)); ?>
                <div class="space-y-1">
                    <div class="flex items-center">
                        <span class="flex-1 text-sm font-bold"><?php echo e($comps[$k]->name_ar ?? $k); ?></span>
                        <span class="text-sm font-bold w-[34px] text-center"><?php echo e(ar($score)); ?></span>
                        <span class="text-xs w-[64px] text-center text-text-2">وزن <?php echo e(\App\Support\Ar::pct($wsum ? $w / $wsum * 100 : 0)); ?></span>
                    </div>
                    <div class="h-1.5 bg-track rounded overflow-hidden"><div class="h-1.5 bg-green" style="width: <?php echo e(min(100, $score)); ?>%"></div></div>
                    <span class="text-xs text-muted">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php switch($k):
                            case ('quality'): ?> متوسط درجات التسميع الشهر ده (<?php echo e(\App\Support\Ar::num($d['avg_score'] ?? 0)); ?> من ١٠ · <?php echo e(ar($d['recitations'] ?? 0)); ?> تسميع) <?php break; ?>
                            <?php case ('achievement'): ?> <?php echo e(\App\Support\Ar::pct($d['achievement_raw'] ?? 0)); ?> من المتوقع لفئة <?php echo e($e->band?->name); ?> (أقصى درجة ١٠٠) <?php break; ?>
                            <?php case ('retention'): ?> متوسط ثبات الحفظ في الخريطة آخر الشهر <?php break; ?>
                            <?php case ('commitment'): ?> <?php echo e(ar($d['attended'] ?? 0)); ?> من <?php echo e(ar($d['scheduled'] ?? 0)); ?> <?php echo e($child->halaqa_id ? 'حصة' : 'يوم'); ?> <?php break; ?>
                        <?php endswitch; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </span>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </div>

        <div class="bg-surface rounded-card p-3.5 space-y-2">
            <strong class="text-[15px]">المتوقع حسب السن (لائحة الدار)</strong>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $bands; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="flex text-[13px] px-2.5 py-2 rounded-lg <?php echo e($b->id === $e->age_band_id ? 'bg-mint text-accent font-bold' : 'bg-paper text-text-2'); ?>">
                    <span class="flex-1"><?php echo e($b->name); ?></span><span class="font-bold"><?php echo e($b->expected_pages_month == 2 ? 'صفحتين' : ($b->expected_pages_month == 1 ? 'صفحة' : \App\Support\Ar::num($b->expected_pages_month).' '.($b->expected_pages_month > 10 ? 'صفحة' : 'صفحات'))); ?> / شهر</span>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <span class="text-xs text-muted"><?php echo e($first); ?> حفظ <?php echo e(\App\Support\Ar::num($d['pages'] ?? 0, 1)); ?> صفحة الشهر ده = <?php echo e(\App\Support\Ar::pct($d['achievement_raw'] ?? 0)); ?> من المتوقع لسنه</span>
        </div>

        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('seePeers', $child)): ?>
        <div class="bg-surface rounded-card p-3.5 space-y-2.5">
            <strong class="text-[15px]">مقارنة بالأقران</strong>
            <div class="flex flex-wrap -m-[3px]">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = ['age' => 'نفس السن', 'halaqa' => 'نفس الحلقة', 'dar' => 'كل الدار']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($k !== 'halaqa' || $child->halaqa_id): ?><?php if (isset($component)) { $__componentOriginalba50127835a1acb6a4b9a6fac0dd3a67 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalba50127835a1acb6a4b9a6fac0dd3a67 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.pill','data' => ['class' => 'm-[3px]','on' => $group === $k,'wire:click' => '$set(\'group\', \''.e($k).'\')']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('pill'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['class' => 'm-[3px]','on' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($group === $k),'wire:click' => '$set(\'group\', \''.e($k).'\')']); ?><?php echo e($l); ?> <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalba50127835a1acb6a4b9a6fac0dd3a67)): ?>
<?php $attributes = $__attributesOriginalba50127835a1acb6a4b9a6fac0dd3a67; ?>
<?php unset($__attributesOriginalba50127835a1acb6a4b9a6fac0dd3a67); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalba50127835a1acb6a4b9a6fac0dd3a67)): ?>
<?php $component = $__componentOriginalba50127835a1acb6a4b9a6fac0dd3a67; ?>
<?php unset($__componentOriginalba50127835a1acb6a4b9a6fac0dd3a67); ?>
<?php endif; ?><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </div>
            <?php ($pos = fn ($v) => max(0, min(100, ($v - 50) * 2))); ?>
            <div class="relative h-11 bg-paper rounded-tile" dir="ltr">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $peers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <span class="absolute w-2.5 h-2.5 rounded-full" style="background: var(--peer-dot); top: <?php echo e(8 + ($i % 3) * 10); ?>px; left: calc(<?php echo e($pos($v)); ?>% - 5px)"></span>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                <span class="absolute w-[18px] h-[18px] rounded-full bg-gold border-[3px] border-accent" style="top: 10px; left: calc(<?php echo e($pos($e->final_score)); ?>% - 12px)" aria-label="<?php echo e($first); ?>"></span>
            </div>
            <div class="flex justify-between text-[11px] text-muted" dir="ltr"><span>٥٠</span><span>٧٥</span><span>١٠٠</span></div>
            <?php ($pct = ['age' => $e->percentile_age, 'halaqa' => $e->percentile_halaqa, 'dar' => $e->percentile_dar][$group]); ?>
            <?php ($gname = ['age' => 'أقرانه في نفس السن بالدار', 'halaqa' => 'زملائه في الحلقة', 'dar' => 'كل أطفال الدار'][$group]); ?>
            <div class="text-sm leading-[1.7]">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($pct === null): ?> مجموعة صغيرة (<?php echo e(ar($groupSize)); ?> أطفال) — النسبة بتظهر لما المجموعة تبقى ٥ أو أكتر.
                <?php else: ?> <?php echo e($first); ?> أعلى من <strong class="text-green"><?php echo e(\App\Support\Ar::pct($pct)); ?></strong> من <?php echo e($gname); ?> (<?php echo e(ar($groupSize)); ?> طفل). <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </div>
            <div class="text-xs text-muted leading-[1.6]">المقارنة دي بتظهر للإدارة والمحفظ وولي الأمر بس. الطفل بيشوف مقارنته بنفسه.</div>
        </div>
        <?php endif; ?>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($e->teacher_comment): ?>
            <div class="bg-mint text-accent rounded-card p-3.5 text-sm"><strong>كلمة المحفظ:</strong> <?php echo e($e->teacher_comment); ?></div>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('viewDeeds', $child)): ?>
        <?php ($ds = app(\App\Services\Deeds\DeedService::class)); ?>
        <?php ($wk = $ds->summary($child, $ds->weekStart(now()), now())); ?>
        <a href="<?php echo e(route('app.deeds', $child)); ?>" class="flex items-center bg-surface rounded-card p-3.5">
            <span class="flex-1"><b>تقييم الطاعات (الأسبوع ده)</b><span class="block text-sm text-muted"><?php echo e(\App\Support\Ar::pct($wk['percent'])); ?> من الطاعات المطلوبة · <?php echo e(ar($wk['points'])); ?> نقطة</span></span><span class="text-accent font-bold">←</span>
        </a>
    <?php endif; ?>
    <?php
$__split = function ($name, $params = []) {
    return [$name, $params];
};
[$__name, $__params] = $__split('app.history', ['child' => $child,'lazy' => true]);

$__key = 'eh-'.$child->id;

$__key ??= \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::generateKey('lw-2151936996-0', $__key);

$__html = app('livewire')->mount($__name, $__params, $__key);

echo $__html;

unset($__html);
unset($__key);
unset($__name);
unset($__params);
unset($__split);
if (isset($__slots)) unset($__slots);
?>
</div>
<?php /**PATH /home/test.khota.app/app/resources/views/livewire/app/evaluation.blade.php ENDPATH**/ ?>