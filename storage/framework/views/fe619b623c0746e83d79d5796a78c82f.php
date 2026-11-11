<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($paginator->hasPages()): ?>
<nav role="navigation" aria-label="الصفحات" class="flex items-center justify-between text-sm">
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($paginator->onFirstPage()): ?>
        <span class="min-h-[44px] px-4 flex items-center rounded-btn border border-line text-muted opacity-50">السابق</span>
    <?php else: ?>
        <button type="button" wire:click="previousPage('<?php echo e($paginator->getPageName()); ?>')" class="min-h-[44px] px-4 rounded-btn border border-pill-line bg-surface">السابق</button>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <span class="text-muted">صفحة <?php echo e(\App\Support\Ar::digits($paginator->currentPage())); ?> من <?php echo e(\App\Support\Ar::digits($paginator->lastPage())); ?> · <?php echo e(\App\Support\Ar::digits($paginator->total())); ?> سجل</span>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($paginator->hasMorePages()): ?>
        <button type="button" wire:click="nextPage('<?php echo e($paginator->getPageName()); ?>')" class="min-h-[44px] px-4 rounded-btn border border-pill-line bg-surface">التالي</button>
    <?php else: ?>
        <span class="min-h-[44px] px-4 flex items-center rounded-btn border border-line text-muted opacity-50">التالي</span>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</nav>
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
<?php /**PATH /home/test.khota.app/app/resources/views/vendor/pagination/khota.blade.php ENDPATH**/ ?>