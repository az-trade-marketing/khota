
<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['show', 'title']));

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

foreach (array_filter((['show', 'title']), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>
<div x-data="{ open: <?php if ((object) ($show) instanceof \Livewire\WireDirective) : ?>window.Livewire.find('<?php echo e($__livewire->getId()); ?>').entangle('<?php echo e($show->value()); ?>')<?php echo e($show->hasModifier('live') ? '.live' : ''); ?><?php else : ?>window.Livewire.find('<?php echo e($__livewire->getId()); ?>').entangle('<?php echo e($show); ?>')<?php endif; ?>.live }" x-show="open" x-cloak class="fixed top-0 bottom-0 left-0 right-0 z-40 flex items-end lg:items-center justify-center" @keydown.escape.window="open = false">
    <div class="absolute top-0 bottom-0 left-0 right-0 bg-ink bg-opacity-40" @click="open = false"></div>
    <div role="dialog" aria-modal="true" aria-label="<?php echo e($title); ?>" class="relative bg-surface w-full lg:max-w-2xl rounded-t-2xl lg:rounded-card max-h-[90vh] overflow-y-auto p-5">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-bold"><?php echo e($title); ?></h2>
            <button type="button" class="w-11 h-11 flex items-center justify-center rounded-btn text-muted" @click="open = false" aria-label="إغلاق">✕</button>
        </div>
        <?php echo e($slot); ?>

    </div>
</div>
<?php /**PATH /home/test.khota.app/app/resources/views/components/modal.blade.php ENDPATH**/ ?>