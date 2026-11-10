<?php $__env->startSection('body'); ?>
<h1>كشف حضور <?php echo e($halaqa->name); ?> — <?php echo e($periodLabel); ?></h1>
<div class="muted">المحفظ: <?php echo e($halaqa->teacher?->name); ?> · ح = حاضر، ت = متأخر، غ = غايب، ع = بعذر</div>
<table class="t" style="margin-top: 8pt; font-size: 8pt">
  <tr><th>الطفل</th><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $days; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $d): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><th style="text-align: center"><?php echo e(ar($d->day)); ?></th><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?><th>حضور</th></tr>
  <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $children; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <?php ($n = 0); ?>
    <tr><td style="white-space: nowrap"><?php echo e($c->name); ?></td>
      <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $days; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $d): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php ($s = $marks[$c->id][$d->toDateString()] ?? null); ?>
        <?php ($n += in_array($s, ['present', 'late', 'excused'], true) ? 1 : 0); ?>
        <td style="text-align: center; color: <?php echo e($s === 'absent' ? '#B4310A' : '#13261F'); ?>"><?php echo e(['present' => 'ح', 'late' => 'ت', 'absent' => 'غ', 'excused' => 'ع'][$s] ?? ''); ?></td>
      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      <td><?php echo e(ar($n)); ?></td></tr>
  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</table>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('pdf.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/test.khota.app/app/resources/views/pdf/attendance.blade.php ENDPATH**/ ?>