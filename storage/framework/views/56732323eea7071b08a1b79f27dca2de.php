<?php $__env->startSection('content'); ?>
<div class="space-y-3">
    <div class="flex items-center justify-between"><h1 class="text-xl font-bold">التقارير الأسبوعية</h1>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(auth()->user()->can('teach', $child) || auth()->user()->isStaffWide()): ?>
            <form method="POST" action="<?php echo e(route('app.reports.build', $child)); ?>"><?php echo csrf_field(); ?><button class="min-h-[40px] px-3 rounded-btn border border-accent text-accent text-sm font-bold">اعمل تقرير دلوقتي</button></form>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </div>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <a href="<?php echo e(route('app.reports.show', [$child, $r])); ?>" class="flex items-center bg-surface rounded-card p-3 border border-line text-sm">
            <span class="flex-1"><?php echo e(\App\Support\Ar::date($r->week_start)); ?> – <?php echo e(\App\Support\Ar::date($r->week_end)); ?></span>
            <span class="text-muted"><?php echo e(\App\Support\Ar::num($r->data['pages'], 1)); ?> صفحة · <?php echo e(ar($r->data['recitations'])); ?> تسميع</span>
        </a>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <div class="bg-surface rounded-card p-4 text-sm text-muted">لسه مفيش تقارير — بتتعمل كل أسبوع يوم <?php echo e(\App\Support\Ar::DAYS[(int) $settings->get('report_day', 4)]); ?>.</div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/test.khota.app/app/resources/views/reports/index.blade.php ENDPATH**/ ?>