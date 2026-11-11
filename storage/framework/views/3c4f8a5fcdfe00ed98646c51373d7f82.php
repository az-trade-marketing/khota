<div class="space-y-3">
    <a href="<?php echo e(route('app.map', [$child, 'filter' => 'all', 's' => $surah])); ?>" class="text-sm text-accent font-bold">→ رجوع لخريطة السور</a>
    <div class="bg-surface rounded-t-2xl rounded-b-card border border-line p-4 space-y-3">
        <div class="w-10 h-1.5 bg-line rounded-full mx-auto -mt-1"></div>
        <h1 class="text-lg font-bold"><?php echo e($ayah ? 'قسّم الآية '.ar($ayah) : 'قسّم آية'); ?> <span class="text-sm text-muted font-normal">· سورة <?php echo e($name); ?></span></h1>

        <div>
            <div class="text-xs text-muted mb-1.5">اختار الآية <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($longAyat): ?>— الآيات الطويلة متعلّمة بالأخضر<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?></div>
            <div class="flex items-center">
                <input type="number" min="1" max="<?php echo e($ayat); ?>" value="<?php echo e($ayah ?: ''); ?>" placeholder="رقم الآية" aria-label="رقم الآية"
                       class="w-28 min-h-[44px] rounded-btn border border-pill-line px-3" x-on:change="$wire.choose(+$event.target.value)">
                <div class="flex flex-wrap mr-2 -m-[3px]">
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = array_unique(array_merge($longAyat, $splitAyat)); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php if (isset($component)) { $__componentOriginalba50127835a1acb6a4b9a6fac0dd3a67 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalba50127835a1acb6a4b9a6fac0dd3a67 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.pill','data' => ['class' => 'm-[3px] '.e(in_array($a, $longAyat, true) && $ayah !== $a ? '!border-green' : '').'','on' => $ayah === $a,'wire:click' => 'choose('.e($a).')']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('pill'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['class' => 'm-[3px] '.e(in_array($a, $longAyat, true) && $ayah !== $a ? '!border-green' : '').'','on' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($ayah === $a),'wire:click' => 'choose('.e($a).')']); ?><?php echo e(ar($a)); ?><?php echo e(in_array($a, $splitAyat, true) ? ' ✂' : ''); ?> <?php echo $__env->renderComponent(); ?>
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
                </div>
            </div>
        </div>

        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($ayah && $words): ?>
            <div x-data="{
                    cuts: <?php if ((object) ('cuts') instanceof \Livewire\WireDirective) : ?>window.Livewire.find('<?php echo e($__livewire->getId()); ?>').entangle('<?php echo e('cuts'->value()); ?>')<?php echo e('cuts'->hasModifier('live') ? '.live' : ''); ?><?php else : ?>window.Livewire.find('<?php echo e($__livewire->getId()); ?>').entangle('<?php echo e('cuts'); ?>')<?php endif; ?>, n: <?php echo e(count($words)); ?>, min: <?php echo e($minPart); ?>,
                    has(w) { return this.cuts.indexOf(w) !== -1 },
                    toggle(w) { if (this.has(w)) { this.cuts = this.cuts.filter(x => x !== w) } else { this.cuts = this.cuts.concat([w]).sort((a, b) => a - b) } },
                    part(w) { let p = 0; for (const c of this.cuts) { if (w > c) p++ } return p },
                    sizes() { const b = [0].concat(this.cuts, [this.n]); const out = []; for (let i = 1; i < b.length; i++) out.push(b[i] - b[i - 1]); return out },
                    valid() { return this.sizes().every(s => s >= this.min) },
                 }">
                <div class="font-quran text-[22px] leading-[2.3] text-quran" dir="rtl">
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $words; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $w): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <span class="inline rounded px-0.5" :class="part(<?php echo e($w->word_no); ?>) % 2 ? 'bg-gold-soft' : 'bg-mint'"><?php echo e($w->text); ?></span><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($i < count($words) - 1): ?><button type="button"
                            class="inline-block align-middle w-7 h-9 mx-0 relative" x-on:click="toggle(<?php echo e($w->word_no); ?>)"
                            :aria-label="has(<?php echo e($w->word_no); ?>) ? 'شيل القطع بعد كلمة <?php echo e($w->word_no); ?>' : 'اقطع بعد كلمة <?php echo e($w->word_no); ?>'"
                            :aria-pressed="has(<?php echo e($w->word_no); ?>)"><span class="absolute top-1 bottom-1 left-1/2 w-[3px] -ml-[1.5px] rounded"
                            :class="has(<?php echo e($w->word_no); ?>) ? 'bg-gold' : 'bg-transparent'"></span><span x-show="has(<?php echo e($w->word_no); ?>)" x-cloak class="absolute -top-2 left-0 right-0 text-center text-[11px] font-sans">✂</span></button><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </div>
                <div class="flex flex-wrap mt-2 -m-[3px] text-xs">
                    <template x-for="(s, i) in sizes()" :key="i">
                        <span class="m-[3px] rounded-full px-2 py-0.5 font-bold" :class="i % 2 ? 'bg-gold-soft text-gold-ink' : 'bg-mint text-accent'" x-text="'جزء ' + window.khotaDigits(i + 1) + ' · ' + window.khotaDigits(s) + ' كلمة'"></span>
                    </template>
                </div>
                <div x-show="!valid()" class="text-xs text-red mt-1">كل جزء لازم يبقى <?php echo e(ar($minPart)); ?> كلمات على الأقل.</div>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($error): ?><div class="text-xs text-red mt-1" role="alert"><?php echo e($error); ?></div><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                <div class="flex flex-wrap mt-3 -m-1">
                    <?php if (isset($component)) { $__componentOriginal9ae21645af14cbe6f605c53b2fc7ff19 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal9ae21645af14cbe6f605c53b2fc7ff19 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.btn','data' => ['variant' => 'outline','class' => 'm-1','wire:click' => 'suggest']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('btn'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['variant' => 'outline','class' => 'm-1','wire:click' => 'suggest']); ?>تقسيم مقترح <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal9ae21645af14cbe6f605c53b2fc7ff19)): ?>
<?php $attributes = $__attributesOriginal9ae21645af14cbe6f605c53b2fc7ff19; ?>
<?php unset($__attributesOriginal9ae21645af14cbe6f605c53b2fc7ff19); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal9ae21645af14cbe6f605c53b2fc7ff19)): ?>
<?php $component = $__componentOriginal9ae21645af14cbe6f605c53b2fc7ff19; ?>
<?php unset($__componentOriginal9ae21645af14cbe6f605c53b2fc7ff19); ?>
<?php endif; ?>
                    <?php if (isset($component)) { $__componentOriginal9ae21645af14cbe6f605c53b2fc7ff19 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal9ae21645af14cbe6f605c53b2fc7ff19 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.btn','data' => ['variant' => 'danger','class' => 'm-1','xOn:click' => 'cuts = []']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('btn'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['variant' => 'danger','class' => 'm-1','x-on:click' => 'cuts = []']); ?>امسح التقسيم <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal9ae21645af14cbe6f605c53b2fc7ff19)): ?>
<?php $attributes = $__attributesOriginal9ae21645af14cbe6f605c53b2fc7ff19; ?>
<?php unset($__attributesOriginal9ae21645af14cbe6f605c53b2fc7ff19); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal9ae21645af14cbe6f605c53b2fc7ff19)): ?>
<?php $component = $__componentOriginal9ae21645af14cbe6f605c53b2fc7ff19; ?>
<?php unset($__componentOriginal9ae21645af14cbe6f605c53b2fc7ff19); ?>
<?php endif; ?>
                    <?php if (isset($component)) { $__componentOriginal9ae21645af14cbe6f605c53b2fc7ff19 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal9ae21645af14cbe6f605c53b2fc7ff19 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.btn','data' => ['class' => 'm-1 flex-1','wire:click' => 'save','xBind:disabled' => '!valid()']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('btn'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['class' => 'm-1 flex-1','wire:click' => 'save','x-bind:disabled' => '!valid()']); ?>حفظ <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal9ae21645af14cbe6f605c53b2fc7ff19)): ?>
<?php $attributes = $__attributesOriginal9ae21645af14cbe6f605c53b2fc7ff19; ?>
<?php unset($__attributesOriginal9ae21645af14cbe6f605c53b2fc7ff19); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal9ae21645af14cbe6f605c53b2fc7ff19)): ?>
<?php $component = $__componentOriginal9ae21645af14cbe6f605c53b2fc7ff19; ?>
<?php unset($__componentOriginal9ae21645af14cbe6f605c53b2fc7ff19); ?>
<?php endif; ?>
                </div>
                <p class="text-xs text-muted mt-2 leading-5">اضغط في المسافة بعد أي كلمة عشان تقطع أو تشيل القطع. كل جزء بيبقى مقطع لوحده في الخريطة والتسميع وليه قوة حفظ لوحده. التقسيم ده خاص بـ<?php echo e($child->name); ?> بس.</p>
            </div>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </div>
</div>
<?php /**PATH /home/test.khota.app/app/resources/views/livewire/app/split-editor.blade.php ENDPATH**/ ?>