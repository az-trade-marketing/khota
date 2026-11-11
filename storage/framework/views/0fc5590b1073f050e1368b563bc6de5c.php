<?php $__env->startSection('content'); ?>
<?php ([$title, $lines] = config('help.screens.'.$screen, config('help.screens.home'))); ?>
<div class="space-y-3">
    <h1 class="text-xl font-bold">إزاي أستخدم الشاشة دي: <?php echo e($title); ?></h1>
    <div class="bg-surface rounded-card p-4"><ol class="list-decimal pr-5 space-y-2 text-[15px] leading-7"><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $lines; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo e($l); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?></ol></div>
    <div class="flex flex-wrap -m-1 text-sm">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = config('help.screens'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => [$t]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><a href="<?php echo e(route('help', ['screen' => $k])); ?>" class="m-1 min-h-[36px] px-3 flex items-center rounded-full border border-pill-line bg-surface <?php echo e($k === $screen ? 'font-bold' : ''); ?>"><?php echo e($t); ?></a><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </div>
    <div class="text-sm">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = array_filter(['admin' => auth()->user()->isAdmin(), 'teacher' => auth()->user()->hasRole('teacher'), 'parent' => auth()->user()->hasRole('parent')]); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $role => $on): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <a href="<?php echo e(route('guide.pdf', $role)); ?>" target="_blank" class="block text-green font-bold min-h-[36px]">اطبع <?php echo e(config('help.guides.'.$role)[0]); ?> (PDF)</a>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        <a href="<?php echo e(route('privacy')); ?>" class="block text-muted min-h-[36px]">سياسة خصوصية بيانات الأطفال</a>
        <a href="<?php echo e(route('about')); ?>" class="block text-muted min-h-[36px]">عن <?php echo e(\App\Services\Brand::name()); ?> (المصادر والإصدار)</a>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/test.khota.app/app/resources/views/pages/help.blade.php ENDPATH**/ ?>