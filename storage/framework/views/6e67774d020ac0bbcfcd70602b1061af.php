<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['variant' => 'primary', 'type' => 'button', 'href' => null]));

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

foreach (array_filter((['variant' => 'primary', 'type' => 'button', 'href' => null]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>
<?php ($cls = match ($variant) {
    'primary' => 'bg-deep text-on-deep border border-deep',
    'outline' => 'bg-surface text-accent border-[1.5px] border-accent',
    'danger' => 'bg-surface text-red border-[1.5px] border-red',
    'ghost' => 'bg-transparent text-accent border border-transparent',
    default => 'bg-deep text-on-deep',
} . ' inline-flex items-center justify-center min-h-[44px] px-4 rounded-btn text-sm font-bold disabled:opacity-50'); ?>
<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($href): ?>
<a href="<?php echo e($href); ?>" <?php echo e($attributes->merge(['class' => $cls])); ?>><?php echo e($slot); ?></a>
<?php else: ?>
<button type="<?php echo e($type); ?>" <?php echo e($attributes->merge(['class' => $cls])); ?>><?php echo e($slot); ?></button>
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
<?php /**PATH /home/test.khota.app/app/resources/views/components/btn.blade.php ENDPATH**/ ?>