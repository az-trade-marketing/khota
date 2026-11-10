<div class="space-y-3">
    <h1 class="text-xl font-bold">أولادي</h1>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $cards; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <?php ($c = $k['child']); ?>
        <div class="bg-white rounded-card border border-line p-3.5 space-y-3">
            <a href="<?php echo e(route('app.map', $c)); ?>" class="flex items-center">
                <span class="w-11 h-11 rounded-full bg-gold text-deep flex items-center justify-center font-bold text-lg ml-3 flex-shrink-0"><?php echo e($c->initial()); ?></span>
                <span class="flex-1 min-w-0"><span class="block font-bold"><?php echo e($c->name); ?></span><span class="block text-xs text-muted truncate"><?php echo e($c->subtitle()); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($k['family']): ?> · أنت المحفظ في البيت<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?></span></span>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($k['eval']): ?><span class="text-white rounded-full px-2.5 py-1 text-sm font-bold" style="background: <?php echo e($k['eval']->level_color); ?>"><?php echo e(ar($k['eval']->final_score)); ?></span><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </a>
            <div class="grid grid-cols-4 gap-1.5">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = ['strong' => ['bg-green', 'متين'], 'review' => ['bg-gold', 'يراجَع'], 'weak' => ['bg-red', 'بيتنسي'], 'none' => ['bg-sand', 'لسه']]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => [$bg, $l]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div class="bg-paper rounded-tile py-1.5 flex flex-col items-center"><span class="w-2.5 h-2.5 rounded-sm <?php echo e($bg); ?>"></span><strong class="text-sm"><?php echo e(ar($k['counts'][$key])); ?></strong><span class="text-[10px] text-muted"><?php echo e($l); ?></span></div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </div>
            <div class="text-sm space-y-1">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($k['plan']['new']): ?><div>حفظ النهارده: <b><?php echo e($k['plan']['new']['name']); ?> <?php echo e(ar($k['plan']['new']['from'])); ?>–<?php echo e(ar($k['plan']['new']['to'])); ?></b> + مراجعة <?php echo e(ar(count($k['plan']['near']) + count($k['plan']['far']))); ?> مقطع</div><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($k['goal']): ?><div>الهدف: <?php echo e($k['goal']->title); ?>: <?php echo e(\App\Services\Plan\GoalService::statusLabel($k['goal']->forecast_status)); ?></div><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($k['last']): ?><div class="text-muted text-xs">آخر تسميع: <?php echo e(app(\App\Services\Quran\QuranRepo::class)->name($k['last']->surah_no)); ?> — <?php echo e(\App\Support\Ar::num($k['last']->final_score)); ?> <?php echo e($k['last']->grade); ?> · <?php echo e(\App\Support\Ar::date($k['last']->recorded_at)); ?></div><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </div>
            <div class="grid grid-cols-4 gap-1.5 text-xs font-bold text-center">
                <a href="<?php echo e(route('app.map', $c)); ?>" class="min-h-[44px] flex items-center justify-center rounded-btn bg-paper">الخريطة</a>
                <a href="<?php echo e(route('app.plan', $c)); ?>" class="min-h-[44px] flex items-center justify-center rounded-btn bg-paper">الخطة</a>
                <a href="<?php echo e(route('app.eval', $c)); ?>" class="min-h-[44px] flex items-center justify-center rounded-btn bg-paper">التقييم</a>
                <a href="<?php echo e(route('app.record', $c)); ?>" class="min-h-[44px] flex items-center justify-center rounded-btn bg-paper">سجّل من البيت</a>
            </div>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(Route::has('reports.weekly')): ?><a href="<?php echo e(route('reports.weekly', $c)); ?>" class="block text-xs font-bold text-green">التقارير الأسبوعية ←</a><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <div class="bg-white rounded-card p-4 text-sm text-muted">مفيش أطفال مربوطين بحسابك. كلم إدارة الدار.</div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</div>
<?php /**PATH /home/test.khota.app/app/resources/views/livewire/parent/home.blade.php ENDPATH**/ ?>