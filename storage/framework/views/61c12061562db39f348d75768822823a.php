<?php $__env->startSection('title', 'سياسة الخصوصية'); ?>
<?php $__env->startSection('content'); ?>
<div class="bg-surface rounded-card p-5 border border-line">
    <h1 class="text-xl font-bold mb-3">خصوصية بيانات الأطفال</h1>
    <?php echo $__env->make('pages.privacy-body', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.guest', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/test.khota.app/app/resources/views/pages/privacy.blade.php ENDPATH**/ ?>