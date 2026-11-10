<div class="bg-white rounded-card p-3.5 space-y-2">
    <strong class="text-[15px]">آخر التسميع</strong>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <div class="flex items-center border-t border-line pt-2 text-sm" wire:key="h-<?php echo e($r->id); ?>">
            <div class="flex-1 min-w-0">
                <div class="font-bold truncate"><?php echo e(app(\App\Services\Quran\QuranRepo::class)->name($r->surah_no)); ?> <?php echo e(ar($r->ayah_from)); ?>–<?php echo e(ar($r->ayah_to)); ?> <span class="text-xs text-muted font-normal">· <?php echo e(\App\Models\Recitation::KINDS[$r->kind] ?? ''); ?></span></div>
                <div class="text-xs text-muted"><?php echo e(\App\Support\Ar::date($r->recorded_at)); ?> · <?php echo e($r->recorder?->name); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($r->source !== 'halaqa'): ?> · <?php echo e($r->source === 'home' ? 'من البيت' : 'تسجيل صوتي'); ?><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?></div>
            </div>
            <div class="text-left">
                <div class="font-bold" style="color: <?php echo e($r->final_score >= 9 ? '#1E6B47' : ($r->final_score >= 7.5 ? '#8A5A0B' : '#B4310A')); ?>"><?php echo e(\App\Support\Ar::num($r->final_score)); ?> <span class="text-xs"><?php echo e($r->grade); ?></span></div>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($r->isAdjusted()): ?><div class="text-[10px] text-muted">آلي <?php echo e(\App\Support\Ar::num($r->auto_score)); ?> <?php if (isset($component)) { $__componentOriginalb33892fbe9e834c2a1124af4c7507da6 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalb33892fbe9e834c2a1124af4c7507da6 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.adjusted-tag','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('adjusted-tag'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalb33892fbe9e834c2a1124af4c7507da6)): ?>
<?php $attributes = $__attributesOriginalb33892fbe9e834c2a1124af4c7507da6; ?>
<?php unset($__attributesOriginalb33892fbe9e834c2a1124af4c7507da6); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalb33892fbe9e834c2a1124af4c7507da6)): ?>
<?php $component = $__componentOriginalb33892fbe9e834c2a1124af4c7507da6; ?>
<?php unset($__componentOriginalb33892fbe9e834c2a1124af4c7507da6); ?>
<?php endif; ?></div><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </div>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <div class="text-sm text-muted">لسه مفيش تسميع.</div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <?php echo e($rows->links()); ?>

</div>
<?php /**PATH /home/test.khota.app/app/resources/views/livewire/app/history.blade.php ENDPATH**/ ?>