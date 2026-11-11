<?php
    $tint = ['strong' => 'bg-mint', 'review' => 'bg-gold-soft', 'weak' => 'bg-red-soft', 'none' => ''];
    $dot = ['strong' => 'text-green', 'review' => 'text-gold', 'weak' => 'text-red', 'none' => 'hidden'];
    $kidMode = ! auth()->check();
?>
<div class="space-y-2"
     x-data="{
        sel: null, pick: false, q: '', zoom: +(localStorage.getItem('khota-mz') || 0), x0: 0, y0: 0,
        playing() { return $store.player && $store.player.on && $store.player.playing },
        manual(fn) { if (this.playing()) $store.player.follow = false; fn() },
        fit() {
            const el = this.$refs.pages; if (!el) return;
            const avail = Math.max(320, window.innerHeight - el.getBoundingClientRect().top - (window.innerWidth >= 1024 ? 40 : 150));
            let fs = 30; el.style.maxHeight = ''; el.style.fontSize = fs + 'px';
            while (fs > 15 && el.scrollHeight > avail) { fs--; el.style.fontSize = fs + 'px' }
            if (this.zoom > 0) { el.style.fontSize = (fs + this.zoom * 3) + 'px'; el.style.maxHeight = avail + 'px' }
        },
        setZoom(d) { this.zoom = Math.max(0, Math.min(4, this.zoom + d)); localStorage.setItem('khota-mz', this.zoom); this.$nextTick(() => this.fit()) },
        follow(k) {
            if (!$store.player || !$store.player.follow || !k) return;
            if (!document.querySelector('[data-k=&quot;' + k + '&quot;]')) { const [s, a] = k.split(':'); $wire.goAyah(+s, +a) }
        },
        back() { $store.player.follow = true; this.follow($store.player.current()); const el = document.querySelector('.khota-playing'); if (el) el.scrollIntoView({ block: 'center' }) },
     }"
     x-init="if (window.innerWidth >= 1024 && !$wire.spread) $wire.setSpread(true); $nextTick(() => fit())"
     x-on:resize.window.debounce.200ms="fit()"
     x-on:khota-ayah.window="follow($event.detail.k)"
     x-on:keydown.window="if ($event.target.tagName === 'INPUT' || $event.target.tagName === 'SELECT') return; if ($event.key === 'ArrowLeft') manual(() => $wire.flip(1)); if ($event.key === 'ArrowRight') manual(() => $wire.flip(-1))">

    <div class="flex justify-between items-center">
        <h1 class="m-0 text-xl font-bold">المصحف</h1>
        <div class="flex items-center">
            <button type="button" class="w-10 h-10 rounded-full border border-pill-line bg-surface text-sm font-bold" x-on:click="setZoom(-1)" aria-label="تصغير الخط">أ-</button>
            <button type="button" class="w-10 h-10 rounded-full border border-pill-line bg-surface text-sm font-bold mr-1" x-on:click="setZoom(1)" aria-label="تكبير الخط">أ+</button>
            <?php if (isset($component)) { $__componentOriginalba50127835a1acb6a4b9a6fac0dd3a67 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalba50127835a1acb6a4b9a6fac0dd3a67 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.pill','data' => ['class' => 'mr-1','on' => $overlay,'wire:click' => 'toggleOverlay']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('pill'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['class' => 'mr-1','on' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($overlay),'wire:click' => 'toggleOverlay']); ?>ثبات الحفظ: <?php echo e($overlay ? 'ظاهر' : 'مخفي'); ?> <?php echo $__env->renderComponent(); ?>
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
    </div>

    
    <div class="flex flex-wrap items-center -m-[3px]">
        <button type="button" class="m-[3px] min-h-[40px] px-3 rounded-full text-[13px] font-bold border-[1.5px] border-accent bg-surface text-accent" x-on:click="pick = true; $nextTick(() => $refs.sq.focus())">
            سورة <?php echo e(collect($pages)->flatMap(fn ($p) => $p['surahs'])->unique()->map(fn ($s) => $quran->name($s))->implode(' · ')); ?> ▾</button>
        <select aria-label="انتقل لجزء" class="m-[3px] min-h-[40px] rounded-full text-[13px] font-bold border-[1.5px] border-pill-line bg-surface px-2" x-on:change="manual(() => $wire.goJuz(+$event.target.value)); $event.target.value = ''">
            <option value="">الجزء…</option><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($j = 1; $j <= 30; $j++): ?><option value="<?php echo e($j); ?>">الجزء <?php echo e(ar($j)); ?></option><?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </select>
        <select aria-label="انتقل لحزب" class="m-[3px] min-h-[40px] rounded-full text-[13px] font-bold border-[1.5px] border-pill-line bg-surface px-2" x-on:change="manual(() => $wire.goHizb(+$event.target.value)); $event.target.value = ''">
            <option value="">الحزب…</option><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($h = 1; $h <= 60; $h++): ?><option value="<?php echo e($h); ?>">الحزب <?php echo e(ar($h)); ?></option><?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </select>
        <form class="m-[3px] flex items-center" x-on:submit.prevent="manual(() => $wire.goPage(+window.khotaWestern($refs.pg.value)))">
            <input x-ref="pg" inputmode="numeric" placeholder="اذهب لصفحة" aria-label="اذهب لصفحة" class="w-28 min-h-[40px] rounded-full border-[1.5px] border-pill-line bg-surface px-3 text-[13px]">
        </form>
    </div>

    
    <div class="flex items-stretch" wire:key="pages-<?php echo e($first); ?>-<?php echo e(count($pages)); ?>"
         x-init="$nextTick(() => { fit(); if ($store.player && $store.player.on) $store.player.remark() })"
         x-on:touchstart.passive="x0 = $event.touches[0].clientX; y0 = $event.touches[0].clientY"
         x-on:touchend="const dx = $event.changedTouches[0].clientX - x0, dy = $event.changedTouches[0].clientY - y0; if (Math.abs(dx) > 60 && Math.abs(dx) > Math.abs(dy) * 1.5) manual(() => $wire.flip(dx > 0 ? 1 : -1))">
        <div x-ref="pages" class="flex-1 flex items-stretch overflow-y-auto" style="font-size: 26px" wire:loading.class="opacity-60" wire:target="flip,goPage,goSurah,goJuz,goHizb,goAyah">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $pages; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $pi => $pg): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div class="flex-1 min-w-0 bg-page border-[3px] border-double border-ornament rounded-md px-3 pt-2 pb-2 flex flex-col <?php echo e($pi ? 'mr-2' : ''); ?>" data-page="<?php echo e($pg['page']); ?>">
                <div class="flex justify-between text-[12px] font-sans text-muted border-b border-line pb-1 mb-1">
                    <span><?php echo e(collect($pg['surahs'])->map(fn ($s) => 'سورة '.$quran->name($s))->implode(' · ')); ?></span>
                    <span>الجزء <?php echo e(ar($pg['juz'])); ?></span>
                </div>
                <div class="font-quran leading-[2.05] text-justify text-quran flex-1"
                     x-on:click="const el = $event.target.closest('[data-k]'); if (el) { sel = el.dataset.k; $wire.openAyah(el.dataset.k); }">
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $pg['ayat']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($a['a'] === 1): ?>
                            <div class="bg-deep text-banner-gold rounded text-center py-1 my-1.5 font-quran font-bold relative" style="font-size: .8em" role="heading" aria-level="2">سورة <?php echo e($quran->name($a['s'])); ?>

                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($audio): ?><button type="button" class="absolute top-0 bottom-0 left-2 w-10 font-sans text-base" aria-label="شغّل السورة" x-on:click.stop="$dispatch('khota-play', { surah: <?php echo e($a['s']); ?>, child: <?php echo e($kidMode ? 'null' : $child->id); ?> })">▶</button><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?></div>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($a['s'] !== 1 && $a['s'] !== 9): ?><div class="text-center font-quran" style="font-size: .9em"><?php echo e($basmala); ?></div><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        <?php ($k = $a['s'].':'.$a['a']); ?>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(isset($pg['quarters'][$k]) && ! ($a['a'] === 1)): ?><span class="font-sans text-[11px] text-ornament align-middle mx-1">۞ <?php echo e(\App\Services\Quran\MushafData::quarterLabel($pg['quarters'][$k])); ?></span><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        <?php ($c = $overlayMap[$k] ?? 'none'); ?>
                        <span data-k="<?php echo e($k); ?>" class="cursor-pointer rounded px-[2px] <?php echo e(! $lite ? ($tint[$c] ?? '') : ''); ?>"
                              :class="sel === '<?php echo e($k); ?>' ? '!bg-gold-soft shadow-[inset_0_-2px_0_#B7862B]' : ''"><span data-t><?php echo e($a['t']); ?></span><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($lite && $overlay): ?><span class="<?php echo e($dot[$c]); ?> text-sm align-top">●</span><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?> <span class="text-ornament" style="font-size: .75em">﴿<?php echo e(ar($a['a'])); ?>﴾</span></span>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </div>
                <div class="text-center text-[13px] font-sans text-muted pt-1"><?php echo e(ar($pg['page'])); ?></div>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </div>
    </div>

    <div class="flex items-center justify-between">
        <button type="button" class="min-h-[48px] px-3 rounded-btn border border-pill-line bg-surface text-sm font-bold disabled:opacity-40" x-on:click="manual(() => $wire.flip(-1))" <?php if($first <= 1): echo 'disabled'; endif; ?>>الصفحة اللي فاتت ›</button>
        <span class="text-sm text-muted">صفحة <?php echo e(ar($first)); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(count($pages) > 1): ?>–<?php echo e(ar($first + 1)); ?><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?> من ٦٠٤</span>
        <button type="button" class="min-h-[48px] px-3 rounded-btn border border-pill-line bg-surface text-sm font-bold disabled:opacity-40" x-on:click="manual(() => $wire.flip(1))" <?php if($first + count($pages) > 604): echo 'disabled'; endif; ?>>‹ الصفحة الجاية</button>
    </div>

    
    <button type="button" x-cloak x-show="$store.player && $store.player.on && !$store.player.follow" x-on:click="back()"
            class="fixed left-4 right-4 bottom-36 z-30 mx-auto max-w-xs min-h-[48px] rounded-full bg-gold text-on-gold font-bold shadow">ارجع للآية اللي بتتقري</button>

    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(! $kidMode && $canTeach && \Illuminate\Support\Facades\Route::has('app.tasmee')): ?>
        <a href="<?php echo e(route('app.tasmee', [$child, 'surah' => $pages[0]['surahs'][0], 'from' => $pages[0]['ayat'][0]['a'] ?? 1])); ?>" class="flex min-h-[48px] items-center justify-center rounded-btn bg-deep text-on-deep text-sm font-bold">سمّع من الصفحة دي</a>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($audio): ?>
        <div x-data="{ st: '', n: 0, t: 0 }" class="text-sm">
            <button type="button" class="min-h-[44px] font-bold text-accent" x-show="!st"
                    x-on:click="st = 'run'; window.khotaOffline.downloadSurah(<?php echo e($pages[0]['surahs'][0]); ?>, <?php echo e($kidMode ? 'null' : $child->id); ?>, (a, b) => { n = a; t = b }).then(() => st = 'done').catch(() => st = 'err')">⬇ نزّل سورة <?php echo e($quran->name($pages[0]['surahs'][0])); ?> للاستماع بدون نت</button>
            <span x-show="st === 'run'" x-text="'بيتنزل… ' + window.khotaDigits(n) + ' من ' + window.khotaDigits(t)"></span>
            <span x-show="st === 'done'" class="text-green" x-text="'اتنزلت ✓ — التلاوات المحفوظة: ' + window.khotaDigits(window.khotaOffline.usageMb()) + ' ميجا'"></span>
            <span x-show="st === 'err'" class="text-red">التنزيل فشل — جرّب تاني.</span>
        </div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <p class="text-xs text-muted leading-[1.7]">نص المصحف: مشروع تنزيل <a href="http://tanzil.net" target="_blank" rel="noopener" class="underline">tanzil.net</a> — نُسخ كما هو بدون تعديل. الخط: Amiri Quran. الآيات في كل صفحة زي مصحف المدينة؛ تقسيم السطور بيتلف طبيعي.</p>

    
    <template x-if="pick">
        <div>
            <div class="fixed top-0 bottom-0 left-0 right-0 z-40 bg-ink bg-opacity-40" x-on:click="pick = false"></div>
            <div role="dialog" aria-modal="true" aria-label="اختار السورة" class="fixed bottom-0 left-0 right-0 z-50 bg-surface rounded-t-2xl max-h-[80vh] flex flex-col max-w-[640px] mx-auto" x-on:keydown.escape.window="pick = false" x-data="{ names: <?php echo \Illuminate\Support\Js::from($names)->toHtml() ?> }">
                <div class="p-3 border-b border-line"><input x-ref="sq" x-model="q" type="search" placeholder="ابحث باسم السورة أو رقمها" class="w-full min-h-[44px] rounded-btn border border-pill-line px-3"></div>
                <div class="overflow-y-auto p-2 grid grid-cols-2 gap-1">
                    <template x-for="s in names.filter(s => !q || String(s.n) === window.khotaWestern(q) || window.khotaNorm(s.name).indexOf(window.khotaNorm(q)) !== -1)" :key="s.n">
                        <button type="button" class="min-h-[48px] rounded-btn text-right px-3 hover:bg-paper" x-on:click="pick = false; manual(() => $wire.goSurah(s.n))">
                            <span class="text-muted text-xs ml-1" x-text="window.khotaDigits(s.n)"></span><span x-text="s.name"></span><span class="text-muted text-xs mr-1" x-text="'ص ' + window.khotaDigits(s.p)"></span></button>
                    </template>
                </div>
            </div>
        </div>
    </template>

    
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($info): ?>
        <div class="fixed top-0 bottom-0 left-0 right-0 z-40 bg-ink bg-opacity-30" wire:click="$set('sheet', null)" x-on:click="sel = null"></div>
        <div role="dialog" aria-modal="true" aria-label="الآية" class="fixed bottom-0 left-0 right-0 z-50 bg-surface rounded-t-2xl p-4 max-w-[640px] mx-auto space-y-3">
            <div class="flex justify-between items-center">
                <strong>سورة <?php echo e($info['name']); ?> · الآية <?php echo e(ar($info['a'])); ?></strong>
                <button type="button" class="w-11 h-11 text-muted" wire:click="$set('sheet', null)" x-on:click="sel = null" aria-label="إغلاق">✕</button>
            </div>
            <?php ($cat = \App\Services\Memory\Strength::CATS[$info['cat']]); ?>
            <div class="flex items-center text-sm">
                <span class="w-3 h-3 rounded-[3px] ml-2" style="background: <?php echo e($cat['color']); ?>"></span>
                <?php echo e($info['strength'] === null ? 'لسه متحفظتش' : 'ثبات الحفظ '.ar((int) round($info['strength'] * 100)).'٪ — '.$cat['label']); ?>

                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($info['last']): ?><span class="text-muted mr-2">· آخر مراجعة <?php echo e(\App\Support\Ar::date(\Illuminate\Support\Carbon::parse($info['last']))); ?></span><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </div>
            <div>
                <div class="text-xs font-bold text-muted mb-1">الغلطات في الآية دي</div>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $info['errors']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <span class="inline-block text-xs font-bold text-white rounded-full px-2 py-0.5 mb-1" style="background: <?php echo e($e->color); ?>"><?php echo e($e->name_ar); ?> · <?php echo e(\App\Support\Ar::date(\Illuminate\Support\Carbon::parse($e->recorded_at))); ?></span>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <span class="text-xs text-muted">مفيش غلطات متسجلة.</span>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </div>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($audio): ?>
            <div class="flex">
                <button type="button" class="flex-1 min-h-[48px] rounded-btn border-[1.5px] border-accent text-accent text-sm font-bold" wire:click="$set('sheet', null)"
                        x-on:click="sel = null; $dispatch('khota-play', { surah: <?php echo e($info['s']); ?>, from: <?php echo e($info['a']); ?>, child: <?php echo e($kidMode ? 'null' : $child->id); ?> })">▶ اسمع</button>
                <button type="button" class="flex-1 mr-2 min-h-[48px] rounded-btn border-[1.5px] border-accent text-accent text-sm font-bold" wire:click="$set('sheet', null)"
                        x-on:click="sel = null; $dispatch('khota-play', { surah: <?php echo e($info['s']); ?>, from: <?php echo e($info['a']); ?>, to: <?php echo e($info['a']); ?>, child: <?php echo e($kidMode ? 'null' : $child->id); ?>, sheet: true, preset: { each: 5, pause: 1 } })">كرّر واحفظ</button>
            </div>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <div class="flex">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(! $kidMode && $canTeach && \Illuminate\Support\Facades\Route::has('app.tasmee')): ?>
                    <a href="<?php echo e(route('app.tasmee', [$child, 'surah' => $info['s'], 'from' => $info['a']])); ?>" class="flex-1 min-h-[48px] flex items-center justify-center rounded-btn bg-deep text-on-deep text-sm font-bold">سمّع من هنا</a>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(auth()->check() && \App\Services\Memory\SegmentationService::canEdit(auth()->user(), $child) && \Illuminate\Support\Facades\Route::has('app.split')): ?>
                    <a href="<?php echo e(route('app.split', [$child, $info['s'], 'ayah' => $info['a']])); ?>" class="mr-2 min-h-[48px] px-4 flex items-center justify-center rounded-btn border-[1.5px] border-accent text-accent text-sm font-bold">قسّم الآية</a>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </div>
        </div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</div>
<?php /**PATH /home/test.khota.app/app/resources/views/livewire/app/mushaf.blade.php ENDPATH**/ ?>