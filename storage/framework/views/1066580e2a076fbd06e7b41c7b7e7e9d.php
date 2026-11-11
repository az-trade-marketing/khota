<?php
    $ic = ['sun' => 'M12 4V2M12 22v-2M4 12H2M22 12h-2M5 5l1.5 1.5M17.5 17.5L19 19M5 19l1.5-1.5M17.5 6.5L19 5M12 17a5 5 0 1 0 0-10 5 5 0 0 0 0 10z', 'moon' => 'M21 13A9 9 0 1 1 11 3a7 7 0 0 0 10 10z', 'bed' => 'M3 18V8M3 14h18v4M21 14v-3a3 3 0 0 0-3-3h-7v6', 'book' => 'M3 4h7a2 2 0 0 1 2 2v14a2 2 0 0 0-2-2H3zM21 4h-7a2 2 0 0 0-2 2v14a2 2 0 0 1 2-2h7z', 'heart' => 'M12 21s-7-4.5-9-9a5 5 0 0 1 9-3 5 5 0 0 1 9 3c-2 4.5-9 9-9 9z', 'hand' => 'M7 11V6a2 2 0 0 1 4 0v5M11 10V4a2 2 0 0 1 4 0v6M15 10V6a2 2 0 0 1 4 0v8a7 7 0 0 1-7 7h-1a6 6 0 0 1-5-3l-3-5a2 2 0 0 1 3-2l2 2', 'star' => 'M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z'];
    $kid = $mode === 'kid';
?>
<div class="bg-surface rounded-2xl p-3.5 space-y-3 <?php echo e($kid ? 'text-[16px]' : ''); ?>">
    <div class="flex items-center">
        <svg width="46" height="46" viewBox="0 0 36 36" class="ml-3 flex-shrink-0" aria-hidden="true"><circle cx="18" cy="18" r="15" fill="none" stroke="#E3F0E8" stroke-width="5"/><circle cx="18" cy="18" r="15" fill="none" stroke="#1E6B47" stroke-width="5" stroke-dasharray="<?php echo e(round(94.2 * $week['percent'] / 100, 1)); ?> 94.2" transform="rotate(-90 18 18)"/></svg>
        <div class="flex-1"><div class="font-bold text-[17px]"><?php echo e($kid ? 'طاعاتي' : 'طاعات '.explode(' ', $c->name)[0]); ?></div>
            <div class="text-sm text-muted">تقييم الأسبوع <?php echo e(\App\Support\Ar::pct($week['percent'])); ?> · <?php echo e(ar($week['points'])); ?> نقطة</div></div>
    </div>
    <div class="text-sm text-green font-bold"><?php echo e($encourage); ?></div>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(count($days) > 1): ?>
        <div class="flex flex-wrap -m-[3px]">
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $days; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $d): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <button type="button" wire:click="setDay('<?php echo e($d->toDateString()); ?>')" class="m-[3px] min-h-[40px] px-3 rounded-full text-[13px] font-bold border-[1.5px] <?php echo e($day === $d->toDateString() ? 'bg-deep border-deep text-on-deep' : 'bg-surface border-pill-line'); ?>"><?php echo e($d->isToday() ? 'النهارده' : \App\Support\Ar::DAYS[$d->dayOfWeek]); ?></button>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($mode === 'parent' && $pending): ?>
        <button type="button" wire:click="confirmAll" class="w-full min-h-[48px] rounded-btn bg-gold text-on-gold font-bold">أكّد الكل (<?php echo e(ar($pending)); ?> مستني تأكيدك)</button>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <div class="divide-y divide-line">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <?php ($l = $logs[$i->id] ?? null); ?>
            <div class="py-2.5 flex items-center flex-wrap" wire:key="d-<?php echo e($i->id); ?>-<?php echo e($day); ?>">
                <?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['d' => $ic[$i->icon] ?? $ic['star'],'size' => 22,'class' => 'ml-2 text-ornament flex-shrink-0']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['d' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($ic[$i->icon] ?? $ic['star']),'size' => 22,'class' => 'ml-2 text-ornament flex-shrink-0']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
                <span class="flex-1 min-w-[120px] font-bold"><?php echo e($i->name_ar); ?>

                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($l && ! $l->confirmed_at && $l->status !== 'missed'): ?><span class="text-[11px] font-normal text-gold-ink">· <?php echo e($kid ? 'مستني تأكيد بابا/ماما' : 'علّمها الطفل — مستني تأكيدك'); ?></span><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($l && $l->recorded_by_role === 'auto'): ?><span class="text-[11px] font-normal text-green">· اتسجلت من التسميع/الاستماع</span><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </span>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($mode === 'teacher' || ! $open): ?>
                    <span class="text-sm <?php echo e($l && $l->status !== 'missed' ? 'text-green font-bold' : 'text-muted'); ?>"><?php echo e($l ? ['done' => 'تمت', 'late' => 'متأخر', 'missed' => 'فاتت'][$l->status] : '—'); ?></span>
                <?php elseif($i->kind === 'prayer'): ?>
                    <span class="flex">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = ['done' => 'في وقتها', 'late' => 'متأخر', 'missed' => 'فاتت']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $st => $lab): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <button type="button" wire:click="mark(<?php echo e($i->id); ?>, '<?php echo e($st); ?>')" class="mr-1 min-h-[44px] px-2.5 rounded-btn border-[1.5px] text-[13px] font-bold <?php echo e($l && $l->status === $st ? ($st === 'missed' ? 'bg-sand border-sand text-ink' : 'bg-green border-green text-white') : 'bg-surface border-pill-line'); ?>"><?php echo e($lab); ?></button>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </span>
                <?php else: ?>
                    <button type="button" wire:click="mark(<?php echo e($i->id); ?>, '<?php echo e($l ? 'clear' : 'done'); ?>')" <?php if($l && $l->confirmed_at && $kid): echo 'disabled'; endif; ?>
                            class="min-h-[44px] min-w-[96px] px-3 rounded-btn border-[1.5px] font-bold text-[14px] <?php echo e($l ? 'bg-green border-green text-white' : 'bg-surface border-pill-line'); ?>"><?php echo e($l ? 'تمت ✓' : 'عملتها'); ?></button>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($mode === 'parent' && $l && ! $l->confirmed_at): ?><button type="button" wire:click="mark(<?php echo e($i->id); ?>, 'done')" class="mr-1 min-h-[44px] px-2 rounded-btn bg-gold text-on-gold text-[13px] font-bold">تأكيد</button><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </div>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($kid): ?><p class="text-xs text-muted">كل طاعة بتسقي بستانك. اليوم اللي يفوت مبيشيلش نقط كسبتها.</p><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</div>
<?php /**PATH /home/test.khota.app/app/resources/views/livewire/app/deeds-checklist.blade.php ENDPATH**/ ?>