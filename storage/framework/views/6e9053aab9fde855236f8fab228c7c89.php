<div class="space-y-3">
    <h1 class="text-xl font-bold">تسجيلات البيت — مستنية مراجعة</h1>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <a href="<?php echo e(route('app.tasmee', [$r->child, 'surah' => $r->surah_no, 'from' => $r->ayah_from, 'to' => $r->ayah_to, 'recording' => $r->id, 'kind' => 'near_review'])); ?>"
           class="flex items-center bg-surface rounded-card p-3 border border-line">
            <span class="w-10 h-10 rounded-full bg-gold text-on-gold flex items-center justify-center font-bold ml-3"><?php echo e($r->child->initial()); ?></span>
            <span class="flex-1 min-w-0"><span class="block font-bold"><?php echo e($r->child->name); ?></span>
                <span class="block text-xs text-muted"><?php echo e(app(\App\Services\Quran\QuranRepo::class)->name($r->surah_no)); ?> <?php echo e(ar($r->ayah_from)); ?>–<?php echo e(ar($r->ayah_to)); ?> · <?php echo e(\App\Support\Ar::date($r->created_at)); ?> <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($r->duration): ?>· <?php echo e(ar(intdiv($r->duration, 60))); ?>:<?php echo e(ar(str_pad((string) ($r->duration % 60), 2, '0', STR_PAD_LEFT))); ?><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?></span></span>
            <span class="text-sm font-bold text-accent">راجع ←</span>
        </a>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <div class="bg-surface rounded-card p-4 text-sm text-muted">مفيش تسجيلات مستنية ✓</div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</div>
<?php /**PATH /home/test.khota.app/app/resources/views/livewire/app/review-queue.blade.php ENDPATH**/ ?>