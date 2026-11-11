<?php $__env->startSection('content'); ?>
<div class="space-y-3">
    <h1 class="text-xl font-bold">طاعات <?php echo e($child->name); ?></h1>
    <?php
$__split = function ($name, $params = []) {
    return [$name, $params];
};
[$__name, $__params] = $__split('app.deeds-checklist', ['childId' => $child->id,'mode' => 'parent']);

$__key = null;

$__key ??= \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::generateKey('lw-3945478839-0', $__key);

$__html = app('livewire')->mount($__name, $__params, $__key);

echo $__html;

unset($__html);
unset($__key);
unset($__name);
unset($__params);
unset($__split);
if (isset($__slots)) unset($__slots);
?>
    <p class="text-xs text-muted leading-5">الطفل بيعلّم من بستانه، وإنت بتأكد. اللي اتأكد بياخد نقطه كاملة، واللي لسه بياخد نصها لحد ما تأكد (الأسبوع بيقفل ليلة الجمعة). البيانات دي بتظهر للطفل وأولياء أمره ومحفظه والإدارة بس.</p>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/test.khota.app/app/resources/views/app/deeds.blade.php ENDPATH**/ ?>