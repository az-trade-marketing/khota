<?php $__env->startSection('title', 'عن '.\App\Services\Brand::name()); ?>
<?php $__env->startSection('content'); ?>
<div class="bg-surface rounded-card p-5 border border-line space-y-3 text-sm leading-7">
    <h1 class="text-xl font-bold">عن «<?php echo e(\App\Services\Brand::name()); ?>»</h1>
    <p><?php echo e(\App\Services\Brand::tagline()); ?> · <?php echo e($settings->get('dar_name')); ?></p>
    <p><b>الإصدار:</b> <span dir="ltr">v<?php echo e(config('app.version')); ?></span></p>
    <p><b>نص المصحف:</b> نص المصحف من مشروع تنزيل (<a class="underline" href="http://tanzil.net" target="_blank" rel="noopener">tanzil.net</a>) — منقول كما هو دون تعديل (Tanzil Quran Text, CC BY 3.0). الخط: Amiri Quran (SIL OFL).</p>
    <?php ($reciters = \Illuminate\Support\Facades\Schema::hasTable('reciters') ? \App\Models\Reciter::where('active', true)->orderBy('sort')->pluck('name_ar') : collect()); ?>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($reciters->isNotEmpty()): ?>
        <p><b>التلاوات:</b> EveryAyah.com — <?php echo e($reciters->implode('، ')); ?>.</p>
        <p><b>توقيت الكلمات:</b> quran-align (Collin Fair) — CC BY 4.0.</p>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <p><b>خط الواجهة:</b> IBM Plex Sans Arabic (SIL OFL).</p>
    <p><a class="underline" href="<?php echo e(route('privacy')); ?>">خصوصية بيانات الأطفال</a></p>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.guest', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/test.khota.app/app/resources/views/pages/about.blade.php ENDPATH**/ ?>