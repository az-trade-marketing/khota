<div class="space-y-3">
    <h1 class="text-xl font-bold">أولادي</h1>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $children; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <a href="<?php echo e(route('app.map', $c)); ?>" class="flex items-center bg-white rounded-card p-4 border border-line">
            <span class="w-11 h-11 rounded-full bg-gold text-deep flex items-center justify-center font-bold text-lg ml-3"><?php echo e($c->initial()); ?></span>
            <span class="flex-1"><span class="block font-bold"><?php echo e($c->name); ?></span><span class="block text-xs text-muted"><?php echo e($c->subtitle()); ?></span></span>
        </a>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <div class="bg-white rounded-card p-4 text-sm text-muted">مفيش أطفال مربوطين بحسابك. كلم إدارة الدار.</div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</div>
<?php /**PATH /home/test.khota.app/app/resources/views/livewire/parent/home.blade.php ENDPATH**/ ?>