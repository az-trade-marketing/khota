<div class="space-y-3">
    <h1 class="text-xl font-bold">أولادي</h1>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(! auth()->user()->pref('tip_goal') && $cards->isNotEmpty()): ?>
        <div class="bg-mint text-accent rounded-card p-3 text-sm flex items-start" x-data="{ on: true }" x-show="on">
            <span class="flex-1 leading-6"><b>نصيحة:</b> اضغط «حدد هدف» تحت اسم كل طفل واختار هيحفظ إيه وفي قد إيه — وإحنا هنقسّمها على الأيام ونتابع معاك.</span>
            <button type="button" class="font-bold min-h-[40px] px-2" x-on:click="on = false; $wire.dismissTip()">تمام</button>
        </div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $cards; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <?php ($c = $k['child']); ?>
        <div class="bg-surface rounded-card border border-line p-3.5 space-y-3">
            <a href="<?php echo e(route('app.map', $c)); ?>" class="flex items-center">
                <span class="w-11 h-11 rounded-full bg-gold text-on-gold flex items-center justify-center font-bold text-lg ml-3 flex-shrink-0"><?php echo e($c->initial()); ?></span>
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
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($k['goal']): ?>
                    <div>الهدف: <b><?php echo e($k['goal']->title); ?></b> لحد <?php echo e(\App\Support\Ar::date($k['goal']->due_date)); ?> — <?php echo e(\App\Services\Plan\GoalService::statusLabel($k['goal']->forecast_status)); ?></div>
                <?php else: ?>
                    <div class="bg-gold-soft text-gold-ink rounded-btn p-2.5 font-bold">لسه مفيش هدف — حدد هدف عشان نتابع <?php echo e(explode(' ', $c->name)[0]); ?></div>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($k['last']): ?><div class="text-muted text-xs">آخر تسميع: <?php echo e(app(\App\Services\Quran\QuranRepo::class)->name($k['last']->surah_no)); ?> — <?php echo e(\App\Support\Ar::num($k['last']->final_score)); ?> <?php echo e($k['last']->grade); ?> · <?php echo e(\App\Support\Ar::date($k['last']->recorded_at)); ?></div><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </div>
            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('setGoal', $c)): ?>
                <button type="button" class="w-full min-h-[52px] rounded-btn bg-deep text-on-deep font-bold text-[16px]" x-on:click="Livewire.dispatch('open-goal', { child: <?php echo e($c->id); ?> })"><?php echo e($k['goal'] ? 'عدّل الهدف' : 'حدد هدف'); ?></button>
            <?php endif; ?>
            <div class="grid grid-cols-4 gap-1.5 text-xs font-bold text-center">
                <a href="<?php echo e(route('app.map', $c)); ?>" class="min-h-[44px] flex items-center justify-center rounded-btn bg-paper">الخريطة</a>
                <a href="<?php echo e(route('app.plan', $c)); ?>" class="min-h-[44px] flex items-center justify-center rounded-btn bg-paper">الخطة</a>
                <a href="<?php echo e(route('app.eval', $c)); ?>" class="min-h-[44px] flex items-center justify-center rounded-btn bg-paper">التقييم</a>
                <a href="<?php echo e(route('app.deeds', $c)); ?>" class="min-h-[44px] flex items-center justify-center rounded-btn bg-paper">طاعاته</a>
            </div>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(Route::has('app.reports')): ?><a href="<?php echo e(route('app.reports', $c)); ?>" class="block text-xs font-bold text-green">التقارير الأسبوعية ←</a><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <div class="bg-surface rounded-card p-4 text-sm text-muted">مفيش أطفال مربوطين بحسابك. كلم إدارة الدار.</div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</div>
<?php /**PATH /home/test.khota.app/app/resources/views/livewire/parent/home.blade.php ENDPATH**/ ?>