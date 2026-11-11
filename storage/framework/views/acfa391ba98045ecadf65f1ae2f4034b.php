<?php $__env->startSection('body'); ?>
<?php ($d = $e->details ?? []); ?>
<h1>تقرير <?php echo e($child->name); ?> — <?php echo e($periodLabel); ?></h1>
<div class="muted"><?php echo e($child->subtitle()); ?> · الكود <?php echo e($child->code); ?></div>
<table width="100%" style="margin-top: 10pt"><tr>
  <td width="30%" class="box" style="text-align: center">
    <div style="font-size: 30pt; font-weight: bold; color: <?php echo e($e->level_color); ?>"><?php echo e(ar($e->final_score)); ?></div>
    <div class="muted">من ١٠٠</div>
    <div style="font-size: 14pt; font-weight: bold; color: <?php echo e($e->level_color); ?>"><?php echo e($e->level); ?></div>
    <div class="muted">فئة السن <?php echo e($e->band?->name); ?></div>
  </td>
  <td width="4%"></td>
  <td class="box">
    <div>التسميع الشهر ده: <b><?php echo e(ar($d['recitations'] ?? 0)); ?></b> مرة · متوسط الدرجة <b><?php echo e(\App\Support\Ar::num($d['avg_score'] ?? 0)); ?></b> من ١٠</div>
    <div>حفظ جديد: <b><?php echo e(\App\Support\Ar::num($d['pages'] ?? 0, 1)); ?></b> صفحة (المتوقع لسنه <?php echo e(\App\Support\Ar::num($d['expected_pages'] ?? 0)); ?>)</div>
    <div>الحضور: <b><?php echo e(ar($d['attended'] ?? 0)); ?></b> من <?php echo e(ar($d['scheduled'] ?? 0)); ?></div>
    <div>الخريطة النهارده: متين <?php echo e(ar($mem['counts']['strong'])); ?> · يراجَع <?php echo e(ar($mem['counts']['review'])); ?> · بيتنسي <?php echo e(ar($mem['counts']['weak'])); ?> مقطع</div>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($pct !== null): ?><div>أعلى من <b><?php echo e(\App\Support\Ar::pct($pct)); ?></b> من أقرانه في نفس السن بالدار</div><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
  </td>
</tr></table>
<h2>مكونات الدرجة</h2>
<?php ($wsum = array_sum($e->weights ?? [])); ?>
<table class="t">
  <tr><th>المكوّن</th><th>الدرجة</th><th>الوزن</th><th width="40%"></th></tr>
  <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = array_filter($e->weights ?? [], fn ($x) => $x > 0); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $w): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <?php ($sc = (int) round($e->components[$k] ?? 0)); ?>
    <tr><td><?php echo e($comps[$k] ?? $k); ?></td><td><?php echo e(ar($sc)); ?></td><td><?php echo e(\App\Support\Ar::pct($wsum ? $w / $wsum * 100 : 0)); ?></td>
      <td><table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse"><tr>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($sc > 0): ?><td width="<?php echo e(max(1, min(100, $sc))); ?>%" style="background: #1E6B47; height: 7pt; border: 0"></td><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($sc < 100): ?><td width="<?php echo e(100 - max(0, min(100, $sc))); ?>%" style="background: #EDEAE2; height: 7pt; border: 0"></td><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      </tr></table></td></tr>
  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</table>
<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($goal): ?>
  <h2>الهدف</h2>
  <div><?php echo e($goal->title); ?> — لحد <?php echo e(\App\Support\Ar::date($goal->due_date)); ?> · <?php echo e(\App\Services\Plan\GoalService::statusLabel($goal->forecast_status)); ?></div>
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($e->teacher_comment): ?>
  <h2>كلمة المحفظ</h2><div class="box"><?php echo e($e->teacher_comment); ?></div>
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
<h2>آخر التسميع</h2>
<table class="t"><tr><th>التاريخ</th><th>السورة</th><th>النوع</th><th>الدرجة</th></tr>
  <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $recent; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <tr><td><?php echo e(\App\Support\Ar::date($r->recorded_at)); ?></td><td><?php echo e($quran->name($r->surah_no)); ?> <?php echo e(ar($r->ayah_from)); ?>–<?php echo e(ar($r->ayah_to)); ?></td>
      <td><?php echo e(\App\Models\Recitation::KINDS[$r->kind] ?? ''); ?></td><td><?php echo e(\App\Support\Ar::num($r->final_score)); ?> <?php echo e($r->grade); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($r->isAdjusted()): ?> <span class="muted">(معدّل · آلي <?php echo e(\App\Support\Ar::num($r->auto_score)); ?>)</span><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?></td></tr>
  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</table>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('pdf.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/test.khota.app/app/resources/views/pdf/child-report.blade.php ENDPATH**/ ?>