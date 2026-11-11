<div class="space-y-3" x-data="{ sheet: false }">
    <div class="flex justify-between items-center">
        <h1 class="m-0 text-xl font-bold">خريطة السور</h1>
        <a href="<?php echo e(route('help', ['screen' => 'map'])); ?>" class="w-11 h-11 rounded-full border border-pill-line flex items-center justify-center text-lg font-bold text-accent" aria-label="إزاي أستخدم الشاشة دي">؟</a>
    </div>
    
    <div class="grid grid-cols-2 gap-x-3 gap-y-1 bg-surface rounded-tile p-2.5 text-[14px]">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = ['strong' => 'bg-green', 'review' => 'bg-gold', 'weak' => 'bg-red', 'none' => 'bg-sand']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $bg): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <span class="flex items-center"><span class="w-3.5 h-3.5 rounded-[3px] ml-2 flex-shrink-0 <?php echo e($bg); ?>"></span><?php echo e(config('glossary.legend.'.$k)); ?></span>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        <span class="col-span-2 text-xs text-muted">كل مربع = جزء من السورة. <?php echo e(config('glossary.strength_hint')); ?></span>
    </div>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($weak): ?>
        <div class="bg-gold-soft rounded-card p-3">
            <div class="text-[15px] font-bold text-gold-ink mb-2">محتاج مراجعة النهارده</div>
            <div class="flex flex-wrap -m-1">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $weak; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $g): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <button type="button" class="m-1 min-h-[48px] px-3 rounded-btn bg-surface border border-line text-[15px] font-bold"
                            x-on:click="sheet = true; Livewire.dispatch('pick-surah', { surah: <?php echo e($g['n']); ?> })"><?php echo e(app(\App\Services\Quran\QuranRepo::class)->name($g['n'])); ?> <?php echo e(ar($g['from'])); ?>–<?php echo e(ar($g['to'])); ?></button>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </div>
        </div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <input type="search" wire:model.live.debounce.300ms="q" placeholder="ابحث باسم السورة" aria-label="ابحث باسم السورة" class="w-full min-h-[48px] rounded-btn border border-pill-line bg-surface px-3 text-[16px]">

    <div class="flex flex-wrap -m-[3px]">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = \App\Livewire\App\SurahMap::FILTERS; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <?php if (isset($component)) { $__componentOriginalba50127835a1acb6a4b9a6fac0dd3a67 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalba50127835a1acb6a4b9a6fac0dd3a67 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.pill','data' => ['class' => 'm-[3px]','on' => $filter === $k,'wire:click' => 'setFilter(\''.e($k).'\')']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('pill'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['class' => 'm-[3px]','on' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($filter === $k),'wire:click' => 'setFilter(\''.e($k).'\')']); ?><?php echo e($label); ?> <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalba50127835a1acb6a4b9a6fac0dd3a67)): ?>
<?php $attributes = $__attributesOriginalba50127835a1acb6a4b9a6fac0dd3a67; ?>
<?php unset($__attributesOriginalba50127835a1acb6a4b9a6fac0dd3a67); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalba50127835a1acb6a4b9a6fac0dd3a67)): ?>
<?php $component = $__componentOriginalba50127835a1acb6a4b9a6fac0dd3a67; ?>
<?php unset($__componentOriginalba50127835a1acb6a4b9a6fac0dd3a67); ?>
<?php endif; ?>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        <select aria-label="اختار جزء" class="m-[3px] min-h-[36px] rounded-full text-[13px] font-bold border-[1.5px] px-2 <?php echo e(str_starts_with($filter, 'juz') ? 'bg-deep border-deep text-on-deep' : 'bg-surface border-pill-line'); ?>"
                x-on:change="$wire.setFilter('juz' + $event.target.value)">
            <option value="">جزء…</option>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($j = 1; $j <= 30; $j++): ?><option value="<?php echo e($j); ?>" <?php if($filter === 'juz'.$j): echo 'selected'; endif; ?>>الجزء <?php echo e(ar($j)); ?></option><?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </select>
    </div>

    <div class="grid grid-cols-4 gap-1.5">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = ['strong' => ['bg-green', 'متين'], 'review' => ['bg-gold', 'يراجَع'], 'weak' => ['bg-red', 'بيتنسي'], 'none' => ['bg-sand', 'لسه']]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => [$bg, $l]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div class="bg-surface rounded-tile py-2 px-1 flex flex-col items-center">
                <span class="w-3 h-3 rounded-[3px] <?php echo e($bg); ?>"></span>
                <strong class="text-base mt-0.5"><?php echo e(ar($counts[$k])); ?></strong>
                <span class="text-[11px] text-muted"><?php echo e($l); ?></span>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </div>

    <div x-show="sheet" x-cloak class="fixed top-0 bottom-0 left-0 right-0 z-40 bg-ink bg-opacity-40" x-on:click="sheet = false"></div>
    <div x-show="sheet" x-cloak role="dialog" aria-modal="true" aria-label="السورة" id="surah-card"
         class="fixed bottom-0 left-0 right-0 z-50 max-w-[640px] mx-auto max-h-[88vh] overflow-y-auto rounded-t-2xl" x-on:keydown.escape.window="sheet = false">
        <div class="relative"><button type="button" class="absolute top-2 left-2 w-11 h-11 z-10 text-muted" x-on:click="sheet = false" aria-label="إغلاق">✕</button>
        <?php
$__split = function ($name, $params = []) {
    return [$name, $params];
};
[$__name, $__params] = $__split('app.surah-card', ['child' => $child,'surah' => $sel]);

$__key = 'card-'.$child->id;

$__key ??= \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::generateKey('lw-3749426061-0', $__key);

$__html = app('livewire')->mount($__name, $__params, $__key);

echo $__html;

unset($__html);
unset($__key);
unset($__name);
unset($__params);
unset($__split);
if (isset($__slots)) unset($__slots);
?></div>
    </div>

    <div class="bg-surface rounded-card p-1.5"
         x-data x-on:click="const b = $event.target.closest('[data-n]'); if (!b) return; $el.querySelectorAll('[data-n].bg-mint').forEach((x) => x.classList.remove('bg-mint')); b.classList.add('bg-mint'); Livewire.dispatch('pick-surah', { surah: +b.dataset.n }); sheet = true">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <button type="button" wire:key="row-<?php echo e($r['n']); ?>" data-n="<?php echo e($r['n']); ?>" aria-label="سورة <?php echo e($r['name']); ?>"
                    class="w-full flex items-center p-2 rounded-tile text-ink text-right <?php echo e($sel === $r['n'] ? 'bg-mint' : ''); ?>">
                <span class="w-[74px] flex-shrink-0 flex flex-col text-right ml-2">
                    <span class="text-sm font-bold"><?php echo e($r['name']); ?></span>
                    <span class="text-[11px] text-muted"><?php echo e(ar($r['n'])); ?> · <?php echo e(ar($r['ayat'])); ?> آية</span>
                </span>
                <span class="flex-1 grid gap-[3px]" style="grid-template-columns: repeat(auto-fill, 15px)">
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $r['cells']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if (isset($component)) { $__componentOriginal5e690f0f6336822c3bc86a57cff633e0 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal5e690f0f6336822c3bc86a57cff633e0 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.seg-cell','data' => ['c' => $c]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('seg-cell'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['c' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($c)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal5e690f0f6336822c3bc86a57cff633e0)): ?>
<?php $attributes = $__attributesOriginal5e690f0f6336822c3bc86a57cff633e0; ?>
<?php unset($__attributesOriginal5e690f0f6336822c3bc86a57cff633e0); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal5e690f0f6336822c3bc86a57cff633e0)): ?>
<?php $component = $__componentOriginal5e690f0f6336822c3bc86a57cff633e0; ?>
<?php unset($__componentOriginal5e690f0f6336822c3bc86a57cff633e0); ?>
<?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </span>
            </button>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($canMore): ?>
            <div x-data x-init="if ('IntersectionObserver' in window) { const o = new IntersectionObserver((e) => { if (e[0].isIntersecting) { $wire.more(); } }); o.observe($el); }">
                <button type="button" wire:click="more" class="w-full min-h-[44px] text-sm font-bold text-accent">المزيد</button>
            </div>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </div>
    <?php
$__split = function ($name, $params = []) {
    return [$name, $params];
};
[$__name, $__params] = $__split('app.history', ['child' => $child,'lazy' => true]);

$__key = 'hist-'.$child->id;

$__key ??= \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::generateKey('lw-3749426061-1', $__key);

$__html = app('livewire')->mount($__name, $__params, $__key);

echo $__html;

unset($__html);
unset($__key);
unset($__name);
unset($__params);
unset($__split);
if (isset($__slots)) unset($__slots);
?>
</div>
<?php /**PATH /home/test.khota.app/app/resources/views/livewire/app/surah-map.blade.php ENDPATH**/ ?>