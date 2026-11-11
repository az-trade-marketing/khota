<?php $__env->startSection('title', 'التحقق بخطوتين'); ?>
<?php $__env->startSection('content'); ?>
<form method="POST" action="<?php echo e(route('twofactor.verify')); ?>" class="bg-surface rounded-card p-5 border border-line space-y-4"><?php echo csrf_field(); ?>
    <h1 class="text-xl font-bold">التحقق بخطوتين</h1>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($setup): ?>
        <p class="text-sm text-muted leading-6">امسح الكود ده بتطبيق Google Authenticator أو أي تطبيق مشابه، أو اكتب المفتاح، وبعدين اكتب الـ٦ أرقام.</p>
        <div class="flex justify-center"><?php echo $qr; ?></div>
        <div class="text-xs text-center" dir="ltr"><?php echo e(trim(chunk_split($secret, 4, ' '))); ?></div>
    <?php else: ?>
        <p class="text-sm text-muted">اكتب الـ٦ أرقام اللي في تطبيق التحقق.</p>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <input name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="10" dir="ltr" class="w-full min-h-[52px] rounded-btn border border-pill-line px-3 text-2xl text-center tracking-[0.4em]" aria-label="الكود">
    <?php if (isset($component)) { $__componentOriginal45c27ef3e6d5d72689a68e0d58751167 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal45c27ef3e6d5d72689a68e0d58751167 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.field-error','data' => ['name' => 'code']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('field-error'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'code']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal45c27ef3e6d5d72689a68e0d58751167)): ?>
<?php $attributes = $__attributesOriginal45c27ef3e6d5d72689a68e0d58751167; ?>
<?php unset($__attributesOriginal45c27ef3e6d5d72689a68e0d58751167); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal45c27ef3e6d5d72689a68e0d58751167)): ?>
<?php $component = $__componentOriginal45c27ef3e6d5d72689a68e0d58751167; ?>
<?php unset($__componentOriginal45c27ef3e6d5d72689a68e0d58751167); ?>
<?php endif; ?>
    <button class="w-full min-h-[48px] rounded-btn bg-deep text-on-deep font-bold">تأكيد</button>
</form>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.guest', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/test.khota.app/app/resources/views/auth/twofactor.blade.php ENDPATH**/ ?>