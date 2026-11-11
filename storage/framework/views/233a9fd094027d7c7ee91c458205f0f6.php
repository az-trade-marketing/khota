<?php $__env->startSection('title', 'اللينك مش صالح'); ?>
<?php $__env->startSection('content'); ?>
<div class="bg-surface rounded-card p-5 border border-line space-y-3 text-center">
    <h1 class="text-xl font-bold">اللينك ده مش صالح</h1>
    <p class="text-sm text-muted leading-6">يمكن اتستخدم قبل كده أو عدى عليه ٧٢ ساعة. اطلب لينك جديد من إدارة الدار أو المحفظ.</p>
    <a href="<?php echo e(route('login')); ?>" class="inline-block mt-2 text-green font-bold">صفحة الدخول</a>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.guest', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/test.khota.app/app/resources/views/auth/invite-invalid.blade.php ENDPATH**/ ?>