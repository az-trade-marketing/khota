<html dir="rtl"><head><meta charset="utf-8"><style>
  body { font-family: plex; color: #13261F; direction: rtl; text-align: center; }
  .frame { border: 4pt double #B7862B; padding: 26pt 30pt; height: 150mm; }
</style></head><body>
<div class="frame">
  <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($logo): ?><img src="<?php echo e($logo); ?>" height="60"><br><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
  <div style="font-size: 14pt; color: #55645D"><?php echo e($settings->get('dar_name')); ?></div>
  <div style="font-size: 30pt; font-weight: bold; color: #123B2E; margin-top: 14pt"><?php echo e($title); ?></div>
  <div style="font-size: 14pt; margin-top: 16pt">تشهد إدارة الدار بأن</div>
  <div style="font-size: 26pt; font-weight: bold; color: #1E6B47; margin-top: 8pt"><?php echo e($child->name); ?></div>
  <div style="font-size: 16pt; margin-top: 12pt">أتمّ حفظ <b><?php echo e($what); ?></b></div>
  <div style="font-size: 12pt; color: #55645D; margin-top: 10pt">بتاريخ <?php echo e(\App\Support\Ar::date(now())); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($child->halaqa): ?> · <?php echo e($child->halaqa->name); ?> · <?php echo e($child->halaqa->teacher?->name); ?><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?></div>
  <table width="100%" style="margin-top: 30pt; font-size: 12pt"><tr>
    <td style="text-align: center">المحفظ<br><br>..................</td><td style="text-align: center">إدارة الدار<br><br>..................</td></tr></table>
</div>
</body></html>
<?php /**PATH /home/test.khota.app/app/resources/views/pdf/certificate.blade.php ENDPATH**/ ?>