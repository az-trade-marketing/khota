<?php ($pill = fn ($on) => 'min-h-[36px] px-3 rounded-full text-[13px] font-bold border-[1.5px] m-[3px] '.($on ? 'bg-deep border-deep text-on-deep' : 'bg-surface border-pill-line text-ink').(! $canEdit ? ' opacity-60' : '')); ?>
<div class="bg-surface rounded-card p-3.5 border-2 border-accent space-y-2.5">
    <div class="flex justify-between items-center">
        <strong class="text-[17px]">سورة <?php echo e($name); ?></strong>
        <span class="text-xs text-muted"><?php echo e(ar($ayat)); ?> آية · <?php echo e(ar(count($segs))); ?> مقطع</span>
    </div>
    <div class="max-h-[170px] overflow-y-auto space-y-1.5" wire:loading.class="opacity-60">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $segs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $g): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <?php ($pct = $g['s'] === null ? 0 : (int) round($g['s'] * 100)); ?>
            <?php ($cat = \App\Services\Memory\Strength::CATS[$g['c']]); ?>
            <div class="flex items-center text-[13px]" wire:key="sg-<?php echo e($g['id']); ?>">
                <span class="w-[88px] flex-shrink-0 text-text-2 leading-4 ml-2"><?php echo e($g['label']); ?></span>
                <div class="flex-1 h-2 bg-track rounded overflow-hidden"><div class="h-2" style="width: <?php echo e($pct); ?>%; background: <?php echo e($cat['color']); ?>"></div></div>
                <span class="w-[72px] flex-shrink-0 text-xs font-bold mr-2" style="color: <?php echo e($cat['text']); ?>"><?php echo e($g['s'] === null ? 'لسه' : $cat['label'].' '.ar($pct).'٪'); ?></span>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($audio): ?><button type="button" class="w-8 h-8 flex-shrink-0 text-accent" aria-label="اسمع المقطع وكرّره"
                    x-on:click="$dispatch('khota-play', { surah: <?php echo e($surah); ?>, from: <?php echo e($g['from']); ?>, to: <?php echo e($g['to']); ?>, wf: <?php echo e($g['part'] ? $g['wf'] : 'null'); ?>, wt: <?php echo e($g['part'] ? $g['wt'] : 'null'); ?>, child: <?php echo e($child->id); ?>, preset: { each: 3, pause: 1 } })">▶</button><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </div>

    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($canTeach || auth()->user()->isStaffWide()): ?>
    <div class="bg-paper rounded-tile p-2.5 space-y-2">
        <div class="text-[13px] font-bold">تقسيم السور الطويلة</div>
        <div class="flex items-center flex-wrap">
            <span class="text-xs text-muted w-[70px]">حجم المقطع</span>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = [5, 10, 15, 20]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <button type="button" class="<?php echo e($pill($plan['mode'] === 'size' && $plan['size'] === $k && ! $manual)); ?>" <?php if($canEdit): ?> wire:click="setSize(<?php echo e($k); ?>)" <?php else: ?> disabled <?php endif; ?>><?php echo e(ar($k)); ?> آيات</button>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <button type="button" class="<?php echo e($pill($plan['mode'] === 'manual' || $manual)); ?>" <?php if($canEdit): ?> wire:click="openManual" <?php else: ?> disabled <?php endif; ?>>تقسيم يدوي</button>
        </div>
        <div class="flex items-center flex-wrap">
            <span class="text-xs text-muted w-[70px]">مين بيحدد</span>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($child->halaqa_id): ?>
                <button type="button" class="<?php echo e($pill($owner === 'teacher')); ?>" <?php if($canTeach): ?> wire:click="setOwner('teacher')" <?php else: ?> disabled <?php endif; ?>>المحفظ</button>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($hasFamily || ! $child->halaqa_id): ?>
                <button type="button" class="<?php echo e($pill($owner === 'parent')); ?>" <?php if($canTeach): ?> wire:click="setOwner('parent')" <?php else: ?> disabled <?php endif; ?>>ولي الأمر</button>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </div>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($manual): ?>
            <div class="border-t border-line pt-2">
                <div class="text-xs text-muted mb-1.5">اضغط على رقم الآية اللي يبدأ عندها مقطع جديد:</div>
                <div class="grid gap-1" style="grid-template-columns: repeat(auto-fill, minmax(38px, 1fr))">
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($a = 1; $a <= $ayat; $a++): ?>
                        <button type="button" wire:click="toggleStart(<?php echo e($a); ?>)" class="min-h-[36px] rounded-lg text-[13px] font-bold border <?php echo e(in_array($a, $starts, true) || $a === 1 ? 'bg-deep text-on-deep border-deep' : 'bg-surface border-pill-line'); ?>"><?php echo e(ar($a)); ?></button>
                    <?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </div>
                <div class="flex mt-2"><?php if (isset($component)) { $__componentOriginal9ae21645af14cbe6f605c53b2fc7ff19 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal9ae21645af14cbe6f605c53b2fc7ff19 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.btn','data' => ['wire:click' => 'saveManual']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('btn'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wire:click' => 'saveManual']); ?>حفظ التقسيم <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal9ae21645af14cbe6f605c53b2fc7ff19)): ?>
<?php $attributes = $__attributesOriginal9ae21645af14cbe6f605c53b2fc7ff19; ?>
<?php unset($__attributesOriginal9ae21645af14cbe6f605c53b2fc7ff19); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal9ae21645af14cbe6f605c53b2fc7ff19)): ?>
<?php $component = $__componentOriginal9ae21645af14cbe6f605c53b2fc7ff19; ?>
<?php unset($__componentOriginal9ae21645af14cbe6f605c53b2fc7ff19); ?>
<?php endif; ?><?php if (isset($component)) { $__componentOriginal9ae21645af14cbe6f605c53b2fc7ff19 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal9ae21645af14cbe6f605c53b2fc7ff19 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.btn','data' => ['variant' => 'ghost','class' => 'mr-2','wire:click' => '$set(\'manual\', false)']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('btn'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['variant' => 'ghost','class' => 'mr-2','wire:click' => '$set(\'manual\', false)']); ?>إلغاء <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal9ae21645af14cbe6f605c53b2fc7ff19)): ?>
<?php $attributes = $__attributesOriginal9ae21645af14cbe6f605c53b2fc7ff19; ?>
<?php unset($__attributesOriginal9ae21645af14cbe6f605c53b2fc7ff19); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal9ae21645af14cbe6f605c53b2fc7ff19)): ?>
<?php $component = $__componentOriginal9ae21645af14cbe6f605c53b2fc7ff19; ?>
<?php unset($__componentOriginal9ae21645af14cbe6f605c53b2fc7ff19); ?>
<?php endif; ?></div>
            </div>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($error): ?><div class="text-xs text-red" role="alert"><?php echo e($error); ?></div><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        <div class="text-xs text-muted leading-[1.6]">التقسيم ده خاص بـ<?php echo e($child->name); ?> بس، وحدده <?php echo e($ownerName); ?>. السور القصيرة بتفضل مقطع واحد.
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($canTeach && ! $canEdit): ?><span class="text-gold-ink">التقسيم دلوقتي بيحدده <?php echo e($owner === 'parent' ? 'ولي الأمر' : 'المحفظ'); ?>.</span><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?></div>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($canEdit && \Illuminate\Support\Facades\Route::has('app.split')): ?>
            <a href="<?php echo e(route('app.split', [$child, $surah])); ?>" class="inline-block text-xs font-bold text-green">قسّم آية طويلة بالكلمات ←</a>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(\Illuminate\Support\Facades\Route::has('app.mushaf')): ?>
        <a href="<?php echo e(route('app.mushaf', [$child, 'surah' => $surah])); ?>" class="flex items-center justify-center min-h-[44px] rounded-tile bg-deep text-on-deep text-sm font-bold">افتح السورة في المصحف</a>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</div>
<?php /**PATH /home/test.khota.app/app/resources/views/livewire/app/surah-card.blade.php ENDPATH**/ ?>