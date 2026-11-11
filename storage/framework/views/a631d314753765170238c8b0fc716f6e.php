<div class="space-y-3">
    <h1 class="text-2xl font-bold">خطتي النهارده</h1>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = [['new', 'أحفظ جديد', 'bg-green'], ['near', 'أربط اللي حفظته', 'bg-gold'], ['far', 'أسقي الشجر العطشان', 'bg-red']]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$k, $label, $sw]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php ($items = $k === 'new' ? ($plan['new'] ? [$plan['new']] : []) : $plan[$k]); ?>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($items): ?>
        <div class="bg-surface rounded-2xl p-3.5 space-y-2">
            <div class="flex items-center"><span class="w-3 h-3 rounded-[3px] ml-2 <?php echo e($sw); ?>"></span><strong><?php echo e($label); ?></strong></div>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $it): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="flex items-center border border-line rounded-tile p-2">
                    <a href="<?php echo e(route('kid.mushaf', ['surah' => $it['surah']])); ?>" class="flex-1 font-bold">سورة <?php echo e($it['name']); ?> <span class="text-xs text-muted font-normal"><?php echo e(ar($it['from'])); ?>–<?php echo e(ar($it['to'])); ?></span></a>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(\App\Services\Audio\Audio::available()): ?>
                        <button type="button" class="min-h-[40px] px-3 rounded-btn bg-green text-white text-sm font-bold" x-on:click="$dispatch('khota-play', { surah: <?php echo e($it['surah']); ?>, from: <?php echo e($it['from']); ?>, to: <?php echo e($it['to']); ?>, preset: { each: <?php echo e($k === 'new' ? 5 : 1); ?>, pause: <?php echo e($k === 'new' ? 1 : 0); ?> } })">▶ اسمع</button>
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </div>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</div>
<?php /**PATH /home/test.khota.app/app/resources/views/livewire/kid/plan.blade.php ENDPATH**/ ?>