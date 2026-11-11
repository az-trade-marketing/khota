<?php $__env->startSection('title', 'تسجيل الدخول'); ?>
<?php $__env->startSection('content'); ?>
<form method="POST" action="<?php echo e(route('login')); ?>" class="bg-surface rounded-card p-5 border border-line space-y-4" novalidate>
    <?php echo csrf_field(); ?>
    <h1 class="text-xl font-bold">تسجيل الدخول</h1>
    <div>
        <label for="login" class="block text-sm font-bold mb-1">رقم الموبايل أو الإيميل</label>
        <input id="login" name="login" type="text" inputmode="email" autocomplete="username" required value="<?php echo e(old('login')); ?>"
               class="w-full min-h-[48px] rounded-btn border border-pill-line px-3 text-base focus:border-accent focus:outline-none" dir="ltr" style="text-align: right">
        <?php if (isset($component)) { $__componentOriginal45c27ef3e6d5d72689a68e0d58751167 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal45c27ef3e6d5d72689a68e0d58751167 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.field-error','data' => ['name' => 'login']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('field-error'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'login']); ?>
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
    </div>
    <div>
        <label for="password" class="block text-sm font-bold mb-1">كلمة السر</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required
               class="w-full min-h-[48px] rounded-btn border border-pill-line px-3 text-base focus:border-accent focus:outline-none" dir="ltr">
        <?php if (isset($component)) { $__componentOriginal45c27ef3e6d5d72689a68e0d58751167 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal45c27ef3e6d5d72689a68e0d58751167 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.field-error','data' => ['name' => 'password']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('field-error'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'password']); ?>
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
    </div>
    <label class="flex items-center text-sm text-muted"><input type="checkbox" name="remember" value="1" checked class="ml-2 w-5 h-5"> افتكرني على الجهاز ده</label>
    <button type="submit" class="w-full min-h-[48px] rounded-btn bg-deep text-on-deep text-base font-bold">دخول</button>
    <p class="text-xs text-muted leading-6">نسيت كلمة السر؟ كلم إدارة الدار أو المحفظ، هيبعتلك لينك جديد على واتساب.</p>
</form>
<div class="text-center mt-4">
    <a href="<?php echo e(route('kid.login')); ?>" class="text-sm text-green font-bold">دخول الطفل بالرمز</a>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.guest', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/test.khota.app/app/resources/views/auth/login.blade.php ENDPATH**/ ?>