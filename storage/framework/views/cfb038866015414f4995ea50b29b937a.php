<div class="space-y-4">
    <select wire:model.live="log" class="min-h-[44px] rounded-btn border border-pill-line bg-surface px-3" aria-label="النوع">
        <option value="">كل الأنواع</option><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $logs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($l); ?>"><?php echo e($l); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </select>
    <?php if (isset($component)) { $__componentOriginal163c8ba6efb795223894d5ffef5034f5 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal163c8ba6efb795223894d5ffef5034f5 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.table','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('table'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
        <thead class="bg-paper text-muted"><tr><th class="text-right p-3">الوقت</th><th class="text-right p-3">مين</th><th class="text-right p-3">النوع</th><th class="text-right p-3">الحدث</th><th class="text-right p-3">التفاصيل</th></tr></thead>
        <tbody>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <tr class="border-t border-line align-top">
                <td class="p-3 whitespace-nowrap text-muted"><?php echo e(\App\Support\Ar::date($a->created_at)); ?> <?php echo e(\App\Support\Ar::time($a->created_at)); ?></td>
                <td class="p-3"><?php echo e($a->causer?->name ?? 'النظام'); ?></td>
                <td class="p-3" dir="ltr" style="text-align: right"><?php echo e($a->log_name); ?></td>
                <td class="p-3" dir="ltr" style="text-align: right"><?php echo e($a->description); ?> <?php echo e($a->subject_type ? '· '.class_basename($a->subject_type).'#'.$a->subject_id : ''); ?></td>
                <td class="p-3 text-xs text-muted max-w-md break-words" dir="ltr" style="text-align: right"><?php echo e(\Illuminate\Support\Str::limit(json_encode($a->properties, JSON_UNESCAPED_UNICODE), 300)); ?></td>
            </tr>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </tbody>
     <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal163c8ba6efb795223894d5ffef5034f5)): ?>
<?php $attributes = $__attributesOriginal163c8ba6efb795223894d5ffef5034f5; ?>
<?php unset($__attributesOriginal163c8ba6efb795223894d5ffef5034f5); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal163c8ba6efb795223894d5ffef5034f5)): ?>
<?php $component = $__componentOriginal163c8ba6efb795223894d5ffef5034f5; ?>
<?php unset($__componentOriginal163c8ba6efb795223894d5ffef5034f5); ?>
<?php endif; ?>
    <?php echo e($rows->links()); ?>

</div>
<?php /**PATH /home/test.khota.app/app/resources/views/livewire/admin/audit.blade.php ENDPATH**/ ?>