<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['dark' => false]));

foreach ($attributes->all() as $__key => $__value) {
    if (in_array($__key, $__propNames)) {
        $$__key = $$__key ?? $__value;
    } else {
        $__newAttributes[$__key] = $__value;
    }
}

$attributes = new \Illuminate\View\ComponentAttributeBag($__newAttributes);

unset($__propNames);
unset($__newAttributes);

foreach (array_filter((['dark' => false]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>
<?php ($cur = \App\Support\Theme::current()); ?>
<form method="POST" action="<?php echo e(route('prefs.theme')); ?>" <?php echo e($attributes->merge(['class' => 'flex'])); ?> x-data
      x-on:submit="const t = $event.submitter.value; try { localStorage.setItem('khota-theme', t) } catch (e) {} if (t === 'auto') document.documentElement.removeAttribute('data-theme'); else document.documentElement.setAttribute('data-theme', t)">
    <?php echo csrf_field(); ?>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = \App\Support\Theme::OPTIONS; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <button name="theme" value="<?php echo e($k); ?>" class="flex-1 min-h-[44px] px-2 text-sm font-bold rounded-btn ml-1 border <?php echo e($cur === $k ? ($dark ? 'bg-white bg-opacity-20 text-white border-transparent' : 'bg-deep text-on-deep border-deep') : ($dark ? 'text-white border-white border-opacity-30' : 'bg-surface border-pill-line')); ?>" aria-pressed="<?php echo e($cur === $k ? 'true' : 'false'); ?>"><?php echo e($l); ?></button>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</form>
<?php /**PATH /home/test.khota.app/app/resources/views/components/theme-switch.blade.php ENDPATH**/ ?>