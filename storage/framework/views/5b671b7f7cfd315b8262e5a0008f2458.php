<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['size' => 22, 'color' => null, 'withDar' => true]));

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

foreach (array_filter((['size' => 22, 'color' => null, 'withDar' => true]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>
<?php ($dar = $settings->get('dar_name')); ?>
<span <?php echo e($attributes->merge(['class' => 'inline-flex items-center'])); ?> style="color: <?php echo e($color ?? 'rgb(var(--c-deep))'); ?>">
    <svg width="<?php echo e($size); ?>" height="<?php echo e($size); ?>" viewBox="0 0 24 24" aria-hidden="true" class="ml-1.5" fill="currentColor">
        <ellipse cx="8" cy="15.5" rx="2.6" ry="4.2" transform="rotate(-12 8 15.5)"/><circle cx="6.2" cy="9.4" r="1"/><circle cx="8.3" cy="8.8" r="1"/><circle cx="10.2" cy="9.6" r="0.9"/>
        <ellipse cx="16" cy="9.5" rx="2.6" ry="4.2" transform="rotate(12 16 9.5)"/><circle cx="14" cy="3.6" r="0.9"/><circle cx="16" cy="2.9" r="1"/><circle cx="18" cy="3.5" r="1"/>
    </svg>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($logo = \App\Services\Brand::logo()): ?><img src="<?php echo e($logo); ?>" alt="" class="ml-1.5" style="height: <?php echo e($size + 4); ?>px; width: auto"><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <span class="font-bold" style="font-size: <?php echo e($size); ?>px; line-height: 1"><?php echo e(\App\Services\Brand::name()); ?></span>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($withDar && $dar): ?>
        <span class="font-medium opacity-80 mr-1.5" style="font-size: <?php echo e(max(12, $size - 8)); ?>px">· <?php echo e($dar); ?></span>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</span>
<?php /**PATH /home/test.khota.app/app/resources/views/components/wordmark.blade.php ENDPATH**/ ?>