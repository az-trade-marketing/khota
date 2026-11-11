<div class="space-y-3">
    <div class="flex items-center justify-between"><h1 class="text-xl font-bold">التنبيهات</h1><button type="button" wire:click="readAll" class="text-sm text-accent font-bold min-h-[40px]">علّم الكل مقروء</button></div>
    <div class="bg-surface rounded-card divide-y divide-line">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $n): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <button type="button" wire:click="open('<?php echo e($n->id); ?>')" class="w-full text-right p-3 flex items-start <?php echo e($n->read_at ? '' : 'bg-mint'); ?>">
                <span class="w-2 h-2 rounded-full mt-2 ml-2 flex-shrink-0 <?php echo e($n->read_at ? 'bg-transparent' : 'bg-green'); ?>"></span>
                <span class="flex-1"><span class="block text-sm"><?php echo e($n->data['text'] ?? ''); ?></span><span class="block text-xs text-muted"><?php echo e(\App\Support\Ar::date($n->created_at)); ?> <?php echo e(\App\Support\Ar::time($n->created_at)); ?></span></span>
            </button>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <div class="p-4 text-sm text-muted">مفيش تنبيهات.</div>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </div>
    <?php echo e($rows->links()); ?>

</div>
<?php /**PATH /home/test.khota.app/app/resources/views/livewire/app/notifications.blade.php ENDPATH**/ ?>