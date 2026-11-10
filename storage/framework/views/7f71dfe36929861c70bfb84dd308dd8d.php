<?php
    $tint = ['strong' => 'bg-mint', 'review' => 'bg-gold-soft', 'weak' => 'bg-red-soft', 'none' => ''];
    $dot = ['strong' => 'text-green', 'review' => 'text-gold', 'weak' => 'text-red', 'none' => 'hidden'];
    $cur = null;
?>
<div class="space-y-3" x-data="{ sel: null, pick: false, q: '' }">
    <div class="flex justify-between items-center">
        <h1 class="m-0 text-xl font-bold">المصحف</h1>
        <?php if (isset($component)) { $__componentOriginalba50127835a1acb6a4b9a6fac0dd3a67 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalba50127835a1acb6a4b9a6fac0dd3a67 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.pill','data' => ['on' => $overlay,'wire:click' => 'toggleOverlay']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('pill'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['on' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($overlay),'wire:click' => 'toggleOverlay']); ?>لون الحفظ: <?php echo e($overlay ? 'شغال' : 'مقفول'); ?> <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalba50127835a1acb6a4b9a6fac0dd3a67)): ?>
<?php $attributes = $__attributesOriginalba50127835a1acb6a4b9a6fac0dd3a67; ?>
<?php unset($__attributesOriginalba50127835a1acb6a4b9a6fac0dd3a67); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalba50127835a1acb6a4b9a6fac0dd3a67)): ?>
<?php $component = $__componentOriginalba50127835a1acb6a4b9a6fac0dd3a67; ?>
<?php unset($__componentOriginalba50127835a1acb6a4b9a6fac0dd3a67); ?>
<?php endif; ?>
    </div>

    
    <div class="flex flex-wrap items-center -m-[3px]">
        <?php if (isset($component)) { $__componentOriginalba50127835a1acb6a4b9a6fac0dd3a67 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalba50127835a1acb6a4b9a6fac0dd3a67 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.pill','data' => ['class' => 'm-[3px]','on' => $mode === 'surah','wire:click' => 'setMode(\'surah\')']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('pill'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['class' => 'm-[3px]','on' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($mode === 'surah'),'wire:click' => 'setMode(\'surah\')']); ?>بالسورة <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalba50127835a1acb6a4b9a6fac0dd3a67)): ?>
<?php $attributes = $__attributesOriginalba50127835a1acb6a4b9a6fac0dd3a67; ?>
<?php unset($__attributesOriginalba50127835a1acb6a4b9a6fac0dd3a67); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalba50127835a1acb6a4b9a6fac0dd3a67)): ?>
<?php $component = $__componentOriginalba50127835a1acb6a4b9a6fac0dd3a67; ?>
<?php unset($__componentOriginalba50127835a1acb6a4b9a6fac0dd3a67); ?>
<?php endif; ?>
        <?php if (isset($component)) { $__componentOriginalba50127835a1acb6a4b9a6fac0dd3a67 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalba50127835a1acb6a4b9a6fac0dd3a67 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.pill','data' => ['class' => 'm-[3px]','on' => $mode === 'page','wire:click' => 'setMode(\'page\')']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('pill'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['class' => 'm-[3px]','on' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($mode === 'page'),'wire:click' => 'setMode(\'page\')']); ?>بالصفحة <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalba50127835a1acb6a4b9a6fac0dd3a67)): ?>
<?php $attributes = $__attributesOriginalba50127835a1acb6a4b9a6fac0dd3a67; ?>
<?php unset($__attributesOriginalba50127835a1acb6a4b9a6fac0dd3a67); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalba50127835a1acb6a4b9a6fac0dd3a67)): ?>
<?php $component = $__componentOriginalba50127835a1acb6a4b9a6fac0dd3a67; ?>
<?php unset($__componentOriginalba50127835a1acb6a4b9a6fac0dd3a67); ?>
<?php endif; ?>
        <button type="button" class="m-[3px] min-h-[36px] px-3 rounded-full text-[13px] font-bold border-[1.5px] border-deep bg-white text-deep" x-on:click="pick = true; $nextTick(() => $refs.sq.focus())">
            سورة <?php echo e(app(\App\Services\Quran\QuranRepo::class)->name($surah)); ?> ▾</button>
        <select aria-label="انتقل لجزء" class="m-[3px] min-h-[36px] rounded-full text-[13px] font-bold border-[1.5px] border-pill-line bg-white px-2" x-on:change="$wire.goJuz(+$event.target.value); $event.target.value = ''">
            <option value="">الجزء…</option><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($j = 1; $j <= 30; $j++): ?><option value="<?php echo e($j); ?>">الجزء <?php echo e(ar($j)); ?></option><?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </select>
        <select aria-label="انتقل لحزب" class="m-[3px] min-h-[36px] rounded-full text-[13px] font-bold border-[1.5px] border-pill-line bg-white px-2" x-on:change="$wire.goHizb(+$event.target.value); $event.target.value = ''">
            <option value="">الحزب…</option><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($h = 1; $h <= 60; $h++): ?><option value="<?php echo e($h); ?>">الحزب <?php echo e(ar($h)); ?></option><?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </select>
    </div>

    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($mode === 'page'): ?>
        <div class="flex items-center justify-between bg-white rounded-tile px-2 py-1">
            <button type="button" class="min-h-[44px] px-3 text-sm font-bold text-deep disabled:opacity-40" wire:click="goPage(<?php echo e($page + 1); ?>)" <?php if($page >= 604): echo 'disabled'; endif; ?>>الصفحة التالية</button>
            <span class="text-sm">صفحة <?php echo e(ar($page)); ?> <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($pageJuz): ?>· الجزء <?php echo e(ar($pageJuz)); ?><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?></span>
            <button type="button" class="min-h-[44px] px-3 text-sm font-bold text-deep disabled:opacity-40" wire:click="goPage(<?php echo e($page - 1); ?>)" <?php if($page <= 1): echo 'disabled'; endif; ?>>السابقة</button>
        </div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

    
    <div class="bg-page border-[3px] border-double border-ornament rounded-md px-3.5 pt-3.5 pb-[18px]" wire:loading.class="opacity-60" wire:target="goSurah,goPage,goJuz,goHizb,setMode">
        <div class="font-quran text-[24px] leading-[2.1] text-justify text-ink"
             x-on:click="const el = $event.target.closest('[data-k]'); if (el) { sel = el.dataset.k; $wire.openAyah(el.dataset.k); }">
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $ayat; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($a['a'] === 1): ?>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($cur !== null): ?></div><div class="font-quran text-[24px] leading-[2.1] text-justify text-ink"><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    <div class="bg-deep text-banner-gold rounded text-center py-1.5 my-2 font-quran text-xl font-bold relative" role="heading" aria-level="2">سورة <?php echo e(app(\App\Services\Quran\QuranRepo::class)->name($a['s'])); ?>

                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($audio): ?><button type="button" class="absolute top-0 bottom-0 left-2 w-10 font-sans text-base" aria-label="شغّل السورة" x-on:click.stop="$dispatch('khota-play', { surah: <?php echo e($a['s']); ?>, child: <?php echo e(auth()->check() ? $child->id : 'null'); ?> })">▶</button><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?></div>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($a['s'] !== 1 && $a['s'] !== 9): ?>
                        <div class="text-center font-quran text-[22px] my-1"><?php echo e($basmala); ?></div>
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                <?php ($cur = $a['s']); ?>
                <?php ($k = $a['s'].':'.$a['a']); ?>
                <?php ($c = $overlayMap[$k] ?? 'none'); ?>
                <span data-k="<?php echo e($k); ?>" class="cursor-pointer rounded px-[3px] mx-[1px] <?php echo e(! $lite ? ($tint[$c] ?? '') : ''); ?>"
                      :class="sel === '<?php echo e($k); ?>' ? '!bg-gold-soft shadow-[inset_0_-2px_0_#B7862B]' : ''"><span data-t><?php echo e($a['t']); ?></span><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($lite && $overlay): ?><span class="<?php echo e($dot[$c]); ?> text-sm align-top">●</span><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?> <span class="text-ornament text-[18px]">﴿<?php echo e(ar($a['a'])); ?>﴾</span></span>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </div>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($canMore): ?>
            <div x-data x-init="if ('IntersectionObserver' in window) { const o = new IntersectionObserver((e) => { if (e[0].isIntersecting) { o.disconnect(); $wire.more(); } }, { rootMargin: '400px' }); o.observe($el); }" class="text-center mt-2">
                <button type="button" wire:click="more" class="min-h-[44px] px-4 text-sm font-bold text-deep">باقي السورة</button>
            </div>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </div>

    <div class="bg-white rounded-btn px-3 py-2.5 text-[13px] text-text-2">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($info): ?>
            الآية <?php echo e(ar($info['a'])); ?> · <?php echo e($info['strength'] === null ? 'لسه متحفظتش' : 'قوة الحفظ '.ar((int) round($info['strength'] * 100)).'٪ ('.\App\Services\Memory\Strength::CATS[$info['cat']]['label'].')'); ?>

        <?php else: ?>
            اضغط على أي آية تشوف قوة حفظها. الألوان بتظهر بس لو «لون الحفظ» شغال.
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </div>

    <div class="flex">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($canTeach && \Illuminate\Support\Facades\Route::has('app.tasmee')): ?>
            <a href="<?php echo e(route('app.tasmee', [$child, 'surah' => $surah])); ?>" class="flex-1 min-h-[48px] flex items-center justify-center rounded-btn bg-deep text-paper text-sm font-bold">سمّع السورة دي</a>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </div>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($mode === 'surah'): ?>
        <div class="flex justify-between text-sm">
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($surah < 114): ?><button type="button" class="min-h-[44px] px-2 font-bold text-deep" wire:click="goSurah(<?php echo e($surah + 1); ?>)">← سورة <?php echo e(app(\App\Services\Quran\QuranRepo::class)->name($surah + 1)); ?></button><?php else: ?><span></span><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($surah > 1): ?><button type="button" class="min-h-[44px] px-2 font-bold text-deep" wire:click="goSurah(<?php echo e($surah - 1); ?>)">سورة <?php echo e(app(\App\Services\Quran\QuranRepo::class)->name($surah - 1)); ?> →</button><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($audio && $mode === 'surah'): ?>
        <div x-data="{ st: '', n: 0, t: 0 }" class="text-sm">
            <button type="button" class="min-h-[44px] font-bold text-deep" x-show="!st"
                    x-on:click="st = 'run'; window.khotaOffline.downloadSurah(<?php echo e($surah); ?>, <?php echo e(auth()->check() ? $child->id : 'null'); ?>, (a, b) => { n = a; t = b }).then(() => st = 'done').catch(() => st = 'err')">⬇ نزّل السورة للاستماع بدون نت</button>
            <span x-show="st === 'run'" x-text="'بيتنزل… ' + window.khotaDigits(n) + ' من ' + window.khotaDigits(t)"></span>
            <span x-show="st === 'done'" class="text-green" x-text="'اتنزلت ✓ — التلاوات المحفوظة: ' + window.khotaDigits(window.khotaOffline.usageMb()) + ' ميجا'"></span>
            <span x-show="st === 'err'" class="text-red">التنزيل فشل — جرّب تاني.</span>
        </div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <p class="text-xs text-muted leading-[1.7]">نص المصحف: مشروع تنزيل <a href="http://tanzil.net" target="_blank" rel="noopener" class="underline">tanzil.net</a> — نُسخ كما هو بدون تعديل. الخط: Amiri Quran.</p>

    
    <template x-if="pick">
        <div>
            <div class="fixed top-0 bottom-0 left-0 right-0 z-40 bg-ink bg-opacity-40" x-on:click="pick = false"></div>
            <div role="dialog" aria-modal="true" aria-label="اختار السورة" class="fixed bottom-0 left-0 right-0 z-50 bg-white rounded-t-2xl max-h-[80vh] flex flex-col max-w-[640px] mx-auto" x-on:keydown.escape.window="pick = false"
                 x-data="{ names: <?php echo \Illuminate\Support\Js::from($names)->toHtml() ?> }">
                <div class="p-3 border-b border-line"><input x-ref="sq" x-model="q" type="search" placeholder="ابحث باسم السورة أو رقمها" class="w-full min-h-[44px] rounded-btn border border-pill-line px-3"></div>
                <div class="overflow-y-auto p-2 grid grid-cols-2 gap-1">
                    <template x-for="s in names.filter(s => !q || String(s.n) === q.replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)) || window.khotaNorm(s.name).indexOf(window.khotaNorm(q)) !== -1)" :key="s.n">
                        <button type="button" class="min-h-[44px] rounded-btn text-right px-3 hover:bg-paper" x-on:click="pick = false; $wire.goSurah(s.n)">
                            <span class="text-muted text-xs ml-1" x-text="window.khotaDigits(s.n)"></span><span x-text="s.name"></span></button>
                    </template>
                </div>
            </div>
        </div>
    </template>

    
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($info): ?>
        <div class="fixed top-0 bottom-0 left-0 right-0 z-40 bg-ink bg-opacity-30" wire:click="$set('sheet', null)" x-on:click="sel = null"></div>
        <div role="dialog" aria-modal="true" aria-label="الآية" class="fixed bottom-0 left-0 right-0 z-50 bg-white rounded-t-2xl p-4 max-w-[640px] mx-auto space-y-3">
            <div class="flex justify-between items-center">
                <strong>سورة <?php echo e($info['name']); ?> · الآية <?php echo e(ar($info['a'])); ?></strong>
                <button type="button" class="w-11 h-11 text-muted" wire:click="$set('sheet', null)" x-on:click="sel = null" aria-label="إغلاق">✕</button>
            </div>
            <?php ($cat = \App\Services\Memory\Strength::CATS[$info['cat']]); ?>
            <div class="flex items-center text-sm">
                <span class="w-3 h-3 rounded-[3px] ml-2" style="background: <?php echo e($cat['color']); ?>"></span>
                <?php echo e($info['strength'] === null ? 'لسه متحفظتش' : 'قوة الحفظ '.ar((int) round($info['strength'] * 100)).'٪ — '.$cat['label']); ?>

                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($info['last']): ?><span class="text-muted mr-2">· آخر مراجعة <?php echo e(\App\Support\Ar::date(\Illuminate\Support\Carbon::parse($info['last']))); ?></span><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </div>
            <div>
                <div class="text-xs font-bold text-muted mb-1">الأخطاء في الآية دي</div>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $info['errors']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <span class="inline-block text-xs font-bold text-white rounded-full px-2 py-0.5 mb-1" style="background: <?php echo e($e->color); ?>"><?php echo e($e->name_ar); ?> · <?php echo e(\App\Support\Ar::date(\Illuminate\Support\Carbon::parse($e->recorded_at))); ?></span>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <span class="text-xs text-muted">مفيش أخطاء متسجلة.</span>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </div>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($audio): ?>
            <div class="flex">
                <button type="button" class="flex-1 min-h-[48px] rounded-btn border-[1.5px] border-deep text-deep text-sm font-bold" wire:click="$set('sheet', null)"
                        x-on:click="sel = null; $dispatch('khota-play', { surah: <?php echo e($info['s']); ?>, from: <?php echo e($info['a']); ?>, child: <?php echo e(auth()->check() ? $child->id : 'null'); ?> })">▶ استمع</button>
                <button type="button" class="flex-1 mr-2 min-h-[48px] rounded-btn border-[1.5px] border-deep text-deep text-sm font-bold" wire:click="$set('sheet', null)"
                        x-on:click="sel = null; $dispatch('khota-play', { surah: <?php echo e($info['s']); ?>, from: <?php echo e($info['a']); ?>, to: <?php echo e($info['a']); ?>, child: <?php echo e(auth()->check() ? $child->id : 'null'); ?>, sheet: true, preset: { each: 5, pause: 1 } })">كرّر واحفظ</button>
            </div>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <div class="flex">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($canTeach && \Illuminate\Support\Facades\Route::has('app.tasmee')): ?>
                    <a href="<?php echo e(route('app.tasmee', [$child, 'surah' => $info['s'], 'from' => $info['a']])); ?>" class="flex-1 min-h-[48px] flex items-center justify-center rounded-btn bg-deep text-paper text-sm font-bold">سمّع من هنا</a>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(auth()->check() && \App\Services\Memory\SegmentationService::canEdit(auth()->user(), $child) && \Illuminate\Support\Facades\Route::has('app.split')): ?>
                    <a href="<?php echo e(route('app.split', [$child, $info['s'], 'ayah' => $info['a']])); ?>" class="mr-2 min-h-[48px] px-4 flex items-center justify-center rounded-btn border-[1.5px] border-deep text-deep text-sm font-bold">قسّم الآية</a>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </div>
        </div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</div>
<?php /**PATH /home/test.khota.app/app/resources/views/livewire/app/mushaf.blade.php ENDPATH**/ ?>