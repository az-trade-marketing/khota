<?php ($opt = fn ($on) => 'min-h-[52px] px-3 rounded-btn border-[1.5px] text-[15px] font-bold text-right '.($on ? 'bg-deep border-deep text-on-deep' : 'bg-surface border-pill-line text-ink')); ?>
<div>
<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($open && $c): ?>
    <div class="fixed top-0 bottom-0 left-0 right-0 z-40 bg-ink bg-opacity-40" wire:click="$set('open', false)"></div>
    <div role="dialog" aria-modal="true" aria-label="حدد هدف" class="fixed bottom-0 left-0 right-0 z-50 bg-surface rounded-t-2xl max-w-[640px] mx-auto max-h-[92vh] overflow-y-auto p-4 space-y-4 text-ink">
        <div class="flex items-center justify-between">
            <strong class="text-lg">هدف <?php echo e($c->name); ?></strong>
            <button type="button" class="w-11 h-11 text-muted" wire:click="$set('open', false)" aria-label="إغلاق">✕</button>
        </div>
        <div class="grid grid-cols-3 gap-1.5 text-center text-xs font-bold" aria-label="الخطوات">
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = ['يحفظ إيه؟', 'في قد إيه؟', 'الملخص']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="rounded-full py-1.5 <?php echo e($step === $i + 1 ? 'bg-deep text-on-deep' : ($step > $i + 1 ? 'bg-mint text-accent' : 'bg-paper text-muted')); ?>"><?php echo e(ar($i + 1)); ?> <?php echo e($l); ?></div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </div>

        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($step === 1): ?>
            <div class="text-[16px] font-bold"><?php echo e($c->name); ?> يحفظ إيه؟</div>
            <div class="grid grid-cols-2 gap-2">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = \App\Livewire\App\GoalWizard::PICKS; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <button type="button" class="<?php echo e($opt($what === $k)); ?>" wire:click="$set('what', '<?php echo e($k); ?>')"><?php echo e($l); ?></button>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                <button type="button" class="<?php echo e($opt($what === 'surahs')); ?>" wire:click="$set('what', 'surahs')">سور معيّنة</button>
                <button type="button" class="<?php echo e($opt($what === 'juzs')); ?>" wire:click="$set('what', 'juzs')">أجزاء</button>
                <button type="button" class="<?php echo e($opt($what === 'continue')); ?> col-span-2" wire:click="$set('what', 'continue')">يكمّل من مكانه لحد…</button>
            </div>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($what === 'surahs'): ?>
                <div class="grid grid-cols-2 gap-2">
                    <label class="text-sm">من سورة<select wire:model="fromSurah" class="w-full min-h-[48px] rounded-btn border border-pill-line bg-surface px-2 mt-1"><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $surahs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $n => $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($n); ?>"><?php echo e(ar($n)); ?> · <?php echo e($s); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?></select></label>
                    <label class="text-sm">لحد سورة<select wire:model="toSurah" class="w-full min-h-[48px] rounded-btn border border-pill-line bg-surface px-2 mt-1"><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $surahs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $n => $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($n); ?>"><?php echo e(ar($n)); ?> · <?php echo e($s); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?></select></label>
                </div>
            <?php elseif($what === 'juzs'): ?>
                <div class="grid grid-cols-2 gap-2">
                    <label class="text-sm">من الجزء<select wire:model="fromJuz" class="w-full min-h-[48px] rounded-btn border border-pill-line bg-surface px-2 mt-1"><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($j = 30; $j >= 1; $j--): ?><option value="<?php echo e($j); ?>"><?php echo e(ar($j)); ?></option><?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?></select></label>
                    <label class="text-sm">لحد الجزء<select wire:model="toJuz" class="w-full min-h-[48px] rounded-btn border border-pill-line bg-surface px-2 mt-1"><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($j = 30; $j >= 1; $j--): ?><option value="<?php echo e($j); ?>"><?php echo e(ar($j)); ?></option><?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?></select></label>
                </div>
            <?php elseif($what === 'continue'): ?>
                <label class="text-sm block">لحد سورة<select wire:model="untilSurah" class="w-full min-h-[48px] rounded-btn border border-pill-line bg-surface px-2 mt-1"><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $surahs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $n => $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($n); ?>"><?php echo e(ar($n)); ?> · <?php echo e($s); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?></select></label>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        <?php elseif($step === 2): ?>
            <div class="text-[16px] font-bold">في قد إيه؟</div>
            <div class="grid grid-cols-2 gap-2">
                <button type="button" class="<?php echo e($opt($howLong === 'duration')); ?>" wire:click="$set('howLong', 'duration')">مدة</button>
                <button type="button" class="<?php echo e($opt($howLong === 'date')); ?>" wire:click="$set('howLong', 'date')">لحد تاريخ</button>
            </div>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($howLong === 'duration'): ?>
                <div class="flex items-center">
                    <input type="number" min="1" max="60" wire:model="amount" class="w-24 min-h-[48px] rounded-btn border border-pill-line px-3 text-center text-lg" aria-label="المدة">
                    <button type="button" class="<?php echo e($opt($unit === 'weeks')); ?> mr-2" wire:click="$set('unit', 'weeks')">أسابيع</button>
                    <button type="button" class="<?php echo e($opt($unit === 'months')); ?> mr-2" wire:click="$set('unit', 'months')">شهور</button>
                </div>
            <?php else: ?>
                <input type="date" wire:model="due" class="w-full min-h-[48px] rounded-btn border border-pill-line px-3" aria-label="الميعاد">
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <?php if (isset($component)) { $__componentOriginal45c27ef3e6d5d72689a68e0d58751167 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal45c27ef3e6d5d72689a68e0d58751167 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.field-error','data' => ['name' => 'due']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('field-error'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'due']); ?>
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
            <div>
                <div class="text-sm font-bold mb-1">بيحفظ كام يوم في الأسبوع؟</div>
                <div class="flex flex-wrap -m-1">
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($d = 1; $d <= 7; $d++): ?><button type="button" class="m-1 w-12 h-12 rounded-full border-[1.5px] font-bold <?php echo e($days === $d ? 'bg-deep border-deep text-on-deep' : 'bg-surface border-pill-line'); ?>" wire:click="$set('days', <?php echo e($d); ?>)"><?php echo e(ar($d)); ?></button><?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <?php ($f = $summary['f']); ?>
            <div class="bg-mint rounded-card p-4 space-y-2 text-[16px] leading-7">
                <div class="font-bold text-lg"><?php echo e($summary['goal']->title); ?></div>
                <div>يعني حوالي <b><?php echo e(ar($f['daily_pace'])); ?> آية في اليوم</b> (≈ <?php echo e(\App\Support\Ar::num($f['pages_per_day'], 1)); ?> صفحة، حوالي <?php echo e(ar($summary['mins'])); ?> دقيقة) — <?php echo e(ar($days)); ?> أيام في الأسبوع.</div>
                <div>يخلص يوم <b><?php echo e($summary['due']); ?></b> <span class="text-sm text-muted">(<?php echo e($summary['due_h']); ?>)</span></div>
                <div class="text-sm text-muted">باقي <?php echo e(ar($f['remaining'])); ?> آية من <?php echo e(ar($f['total'])); ?>.</div>
            </div>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($summary['fast']): ?><div class="bg-gold-soft text-gold-ink rounded-btn p-3 text-sm font-bold">الهدف ده أسرع من المعتاد لسنه (المعتاد حوالي <?php echo e(ar($summary['default'])); ?> آيات في اليوم). ممكن تطوّل المدة.</div><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($existing && $confirmReplace): ?><div class="bg-red-soft text-red rounded-btn p-3 text-sm font-bold">في هدف شغال: «<?php echo e($existing->title); ?>». لو حفظت، الهدف الجديد هيحل مكانه (القديم بيتسجل في التاريخ). اضغط «احفظ الهدف» تاني للتأكيد.</div><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

        <div class="flex">
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($step > 1): ?><button type="button" class="min-h-[52px] px-4 rounded-btn border-[1.5px] border-accent text-accent font-bold" wire:click="back">رجوع</button><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($step < 3): ?>
                <button type="button" class="flex-1 mr-2 min-h-[52px] rounded-btn bg-deep text-on-deep font-bold text-[16px]" wire:click="next">التالي</button>
            <?php else: ?>
                <button type="button" class="flex-1 mr-2 min-h-[52px] rounded-btn bg-deep text-on-deep font-bold text-[16px]" wire:click="save">احفظ الهدف</button>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </div>
    </div>
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</div>
<?php /**PATH /home/test.khota.app/app/resources/views/livewire/app/goal-wizard.blade.php ENDPATH**/ ?>