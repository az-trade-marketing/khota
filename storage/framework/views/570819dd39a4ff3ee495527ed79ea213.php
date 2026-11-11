<html dir="rtl"><head><meta charset="utf-8">
<style>
  body { font-family: plex; color: #13261F; font-size: 11pt; direction: rtl; }
  h1 { font-size: 18pt; color: #123B2E; margin: 0 0 4pt 0; }
  h2 { font-size: 13pt; color: #123B2E; margin: 12pt 0 6pt 0; }
  .muted { color: #55645D; }
  .head { border-bottom: 2pt solid #123B2E; padding-bottom: 6pt; margin-bottom: 10pt; }
  table.t { width: 100%; border-collapse: collapse; }
  table.t th { background: #E3F0E8; color: #123B2E; font-weight: bold; text-align: right; padding: 5pt; border: 0.5pt solid #E4E1D8; }
  table.t td { padding: 5pt; border: 0.5pt solid #E4E1D8; text-align: right; }
  .badge { color: #fff; padding: 3pt 8pt; border-radius: 8pt; font-weight: bold; }
  .box { border: 0.5pt solid #E4E1D8; padding: 8pt; border-radius: 6pt; }
  .bar { background: #EDEAE2; height: 6pt; } .fill { background: #1E6B47; height: 6pt; }
</style></head><body>
<table width="100%" class="head"><tr>
  <td style="text-align: right"><span style="font-size: 16pt; font-weight: bold; color: #123B2E"><?php echo e(\App\Services\Brand::name()); ?></span> <span class="muted">· <?php echo e($settings->get('dar_name')); ?></span></td>
  <td style="text-align: left"><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($logo): ?><img src="<?php echo e($logo); ?>" height="38"><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?></td>
</tr></table>
<?php echo $__env->yieldContent('body'); ?>
</body></html>
<?php /**PATH /home/test.khota.app/app/resources/views/pdf/layout.blade.php ENDPATH**/ ?>