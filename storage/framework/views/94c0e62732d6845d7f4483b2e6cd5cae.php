<?php ($cls = ['present' => 'bg-green border-green text-white', 'late' => 'bg-gold border-gold text-accent', 'absent' => 'bg-red border-red text-white', 'excused' => 'bg-muted border-muted text-white']); ?>
<div class="space-y-3" x-data="{ m: <?php echo \Illuminate\Support\Js::from((object) $marks)->toHtml() ?> }">
    <div class="flex items-center justify-between">
        <h1 class="text-xl font-bold">الحضور · <?php echo e($halaqa->name); ?></h1>
        <input type="date" wire:model.live="date" class="min-h-[44px] rounded-btn border border-pill-line bg-surface px-2 text-sm" aria-label="التاريخ">
    </div>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if (! ($isDay)): ?><div class="bg-gold-soft text-gold-ink rounded-btn p-2 text-sm">اليوم ده مش من أيام الحلقة.</div><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($canMark): ?>
        <button type="button" wire:click="allPresent" x-on:click="<?php $__currentLoopData = $children; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?> if (!m[<?php echo e($c->id); ?>]) m[<?php echo e($c->id); ?>] = 'present'; <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>"
                class="w-full min-h-[48px] rounded-btn bg-deep text-on-deep font-bold">الكل حاضر (للي لسه متعلّمش)</button>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <div class="bg-surface rounded-card divide-y divide-line">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $children; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div class="flex items-center p-2.5" wire:key="att-<?php echo e($c->id); ?>">
                <span class="flex-1 font-bold text-[15px] truncate"><?php echo e($c->name); ?></span>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = \App\Models\Attendance::STATUSES; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <button type="button" <?php if(! $canMark): echo 'disabled'; endif; ?>
                            x-on:click="m[<?php echo e($c->id); ?>] = '<?php echo e($k); ?>'; $wire.mark(<?php echo e($c->id); ?>, '<?php echo e($k); ?>')"
                            :class="m[<?php echo e($c->id); ?>] === '<?php echo e($k); ?>' ? '<?php echo e($cls[$k]); ?>' : 'bg-surface border-pill-line text-ink'"
                            class="mr-1 min-h-[44px] min-w-[52px] px-1.5 rounded-btn border-[1.5px] text-xs font-bold"><?php echo e($l); ?></button>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </div>
    <div class="text-xs text-muted">كل ضغطة بتتحفظ على طول. «بعذر» بيتحسب حضور في التقييم.</div>
</div>
<?php /**PATH /home/test.khota.app/app/resources/views/livewire/app/attendance.blade.php ENDPATH**/ ?>