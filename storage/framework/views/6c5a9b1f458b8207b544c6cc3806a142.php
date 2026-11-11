<div class="space-y-3">
    <h1 class="text-xl font-bold">أولياء أمور حلقتي</h1>
    <p class="text-xs text-muted">ولي أمر نسي كلمة السر؟ اعمله لينك جديد (٧٢ ساعة، مرة واحدة) وابعته على واتساب.</p>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($result): ?>
        <div class="bg-mint rounded-card p-3 space-y-2" role="status">
            <div class="text-sm">لينك جديد لـ <b><?php echo e($result['name']); ?></b></div>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($result['wa']): ?><a href="<?php echo e($result['wa']); ?>" target="_blank" rel="noopener" class="flex items-center justify-center min-h-[48px] rounded-btn bg-green text-white font-bold">ابعت على واتساب</a><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <div class="bg-surface rounded-card divide-y divide-line">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $u): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div class="flex items-center p-3 text-sm">
                <span class="flex-1"><b><?php echo e($u->name); ?></b><span class="block text-xs text-muted"><?php echo e($u->guardianOf->pluck('name')->implode('، ')); ?></span></span>
                <button type="button" wire:click="link(<?php echo e($u->id); ?>)" class="min-h-[40px] px-3 rounded-btn border border-accent text-accent text-xs font-bold">لينك دخول جديد</button>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </div>
</div>
<?php /**PATH /home/test.khota.app/app/resources/views/livewire/app/halaqa-parents.blade.php ENDPATH**/ ?>