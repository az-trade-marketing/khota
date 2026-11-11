<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['on' => false]));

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

foreach (array_filter((['on' => false]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>
<button type="button" <?php echo e($attributes->merge(['class' => 'min-h-[36px] px-3 rounded-full text-[13px] font-bold border-[1.5px] '.($on ? 'bg-deep border-deep text-on-deep' : 'bg-surface border-pill-line text-ink')])); ?> aria-pressed="<?php echo e($on ? 'true' : 'false'); ?>"><?php echo e($slot); ?></button>
<?php /**PATH /home/test.khota.app/app/resources/views/components/pill.blade.php ENDPATH**/ ?>