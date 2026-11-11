
<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['options' => [], 'placeholder' => 'اختار…', 'nullable' => true, 'id' => null]));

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

foreach (array_filter((['options' => [], 'placeholder' => 'اختار…', 'nullable' => true, 'id' => null]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>
<?php ($opts = collect($options)->map(fn ($l, $v) => ['v' => (string) $v, 'l' => (string) $l])->values()); ?>
<div x-data="khotaSelect(<?php echo \Illuminate\Support\Js::from($opts)->toHtml() ?>, <?php echo \Illuminate\Support\Js::from($nullable)->toHtml() ?>)" x-modelable="value" <?php echo e($attributes->whereStartsWith('wire:model')); ?> class="relative" @click.outside="open = false" @keydown.escape="open = false">
    <button type="button" @click="open = !open; $nextTick(() => $refs.q && $refs.q.focus())" id="<?php echo e($id); ?>"
            class="w-full min-h-[44px] rounded-btn border border-pill-line bg-surface px-3 text-right flex items-center justify-between">
        <span x-text="label() || <?php echo \Illuminate\Support\Js::from($placeholder)->toHtml() ?>" :class="value ? '' : 'text-muted'"></span>
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
    </button>
    <div x-show="open" x-cloak class="absolute z-30 mt-1 w-full bg-surface border border-line rounded-btn shadow-sm max-h-64 overflow-y-auto">
        <input x-ref="q" x-model="q" type="search" placeholder="ابحث…" class="w-full border-b border-line px-3 min-h-[44px]" @keydown.enter.prevent="pickFirst()">
        <template x-if="nullable"><button type="button" class="block w-full text-right px-3 min-h-[40px] text-muted hover:bg-paper" @click="pick(null)">— بدون —</button></template>
        <template x-for="o in filtered()" :key="o.v">
            <button type="button" class="block w-full text-right px-3 min-h-[40px] hover:bg-paper" :class="o.v === String(value) ? 'bg-mint font-bold' : ''" @click="pick(o.v)" x-text="o.l"></button>
        </template>
        <div x-show="filtered().length === 0" class="px-3 py-2 text-sm text-muted">مفيش نتايج</div>
    </div>
</div>
<?php /**PATH /home/test.khota.app/app/resources/views/components/searchable-select.blade.php ENDPATH**/ ?>