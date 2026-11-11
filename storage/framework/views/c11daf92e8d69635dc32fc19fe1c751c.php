
<?php ($v = config('app.version')); ?>
<footer <?php echo e($attributes->merge(['class' => 'text-center text-xs text-muted py-4 px-3 leading-6'])); ?>>
    <a href="https://az-eg.net" target="_blank" rel="noopener" class="text-muted underline-offset-2 hover:underline">تصميم وتنفيذ AZ For Trade &amp; Marketing · az-eg.net</a>
    <details class="inline-block align-top">
        <summary class="inline cursor-pointer list-none hover:underline">· الإصدار <span dir="ltr">v<?php echo e($v); ?></span> · <?php echo e(\App\Support\Ar::date(\Illuminate\Support\Carbon::parse(config('app.build_date')), false, false)); ?></summary>
        <div class="mt-2 text-right bg-surface border border-line rounded-card p-3 text-ink max-w-sm mx-auto">
            <div class="font-bold mb-1">ما الجديد</div>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = config('whatsnew'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $ver => $lines): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="text-muted mt-1" dir="ltr" style="text-align: right">v<?php echo e($ver); ?></div>
                <ul class="list-disc pr-5">
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $lines; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo e($l); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </ul>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </div>
    </details>
    <div class="mt-0.5"><?php echo e(config('khota.dedication')); ?></div>
</footer>
<?php /**PATH /home/test.khota.app/app/resources/views/components/az-footer.blade.php ENDPATH**/ ?>