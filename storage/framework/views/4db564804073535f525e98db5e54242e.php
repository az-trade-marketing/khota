<?php $__env->startSection('title', 'التقرير الأسبوعي'); ?>
<?php $__env->startSection('content'); ?>
<?php echo $__env->make('reports.body', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.guest', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/test.khota.app/app/resources/views/reports/public.blade.php ENDPATH**/ ?>