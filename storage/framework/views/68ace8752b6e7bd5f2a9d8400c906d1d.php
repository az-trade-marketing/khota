
<?php
    $u = auth()->user();
    $child = $child ?? null;
    $tab = $tab ?? null;
    $switcher = $u ? \App\Services\ChildSwitcher::groups($u) : [];
    $chip = $child ? app(\App\Services\ChildSummary::class)->memorisedSurahs($child) : null;
?>
<!doctype html>
<html lang="ar" dir="rtl" data-lite="<?php echo e(auth()->user()?->pref('lite') ? 1 : 0); ?>" data-audio-cap="<?php echo e((int) $settings->get('audio_offline_cap_mb', 150)); ?>"<?php echo \App\Support\Theme::attr(); ?>>
<head>
    <meta charset="utf-8">
    <?php if (isset($component)) { $__componentOriginal72819b1a472dfa2b584dc721df4b3063 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal72819b1a472dfa2b584dc721df4b3063 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.theme-head','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('theme-head'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal72819b1a472dfa2b584dc721df4b3063)): ?>
<?php $attributes = $__attributesOriginal72819b1a472dfa2b584dc721df4b3063; ?>
<?php unset($__attributesOriginal72819b1a472dfa2b584dc721df4b3063); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal72819b1a472dfa2b584dc721df4b3063)): ?>
<?php $component = $__componentOriginal72819b1a472dfa2b584dc721df4b3063; ?>
<?php unset($__componentOriginal72819b1a472dfa2b584dc721df4b3063); ?>
<?php endif; ?>
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#123B2E">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <title><?php echo e($title ?? \App\Services\Brand::name()); ?> · <?php echo e($settings->get('dar_name')); ?></title>
    <link rel="preload" href="/fonts/ibm-plex-sans-arabic-400.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/fonts/ibm-plex-sans-arabic-600.woff2" as="font" type="font/woff2" crossorigin>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(! empty($quranFont)): ?>
        <link rel="preload" href="/fonts/amiri-quran.woff2" as="font" type="font/woff2" crossorigin>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="apple-touch-icon" href="<?php echo e(\App\Services\Brand::icon('apple-touch-icon')); ?>">
    <?php echo $__env->yieldPushContent('head'); ?>
    <?php echo \Livewire\Mechanisms\FrontendAssets\FrontendAssets::scriptConfig(); ?>

    <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css', 'resources/js/app.js']); ?>
</head>
<body class="bg-paper text-ink" x-data="{ sheet: false }">
<div class="min-h-screen flex flex-col <?php echo e(! empty($wide) ? 'max-w-[640px] lg:max-w-[1180px]' : 'max-w-[640px]'); ?> mx-auto bg-paper">
    <header class="bg-deep text-on-deep px-5 pt-[18px] pb-3 sticky top-0 z-20">
        <button type="button" class="w-full flex items-center text-right" @click="sheet = true" aria-haspopup="dialog" aria-label="اختيار الطفل والقائمة">
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($child): ?>
                <span class="w-[46px] h-[46px] rounded-full bg-gold text-on-gold flex items-center justify-center font-bold text-xl flex-shrink-0 ml-3"><?php echo e($child->initial()); ?></span>
                <span class="flex flex-col flex-1 min-w-0">
                    <span class="text-lg font-bold truncate"><?php echo e($child->name); ?></span>
                    <span class="text-[13px] text-head-sub truncate"><?php echo e($child->subtitle()); ?></span>
                </span>
                <span class="flex flex-col items-center bg-green rounded-btn px-2.5 py-1.5 flex-shrink-0 mr-2">
                    <span class="text-lg font-bold leading-6"><?php echo e(ar($chip ?? 0)); ?></span>
                    <span class="text-[11px] text-head-sub">سورة</span>
                </span>
            <?php else: ?>
                <span class="flex-1"><?php if (isset($component)) { $__componentOriginal783aa0009ae9ff81934b2531ee6f047c = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal783aa0009ae9ff81934b2531ee6f047c = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.wordmark','data' => ['size' => 24,'color' => '#F7F5EF']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('wordmark'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['size' => 24,'color' => '#F7F5EF']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal783aa0009ae9ff81934b2531ee6f047c)): ?>
<?php $attributes = $__attributesOriginal783aa0009ae9ff81934b2531ee6f047c; ?>
<?php unset($__attributesOriginal783aa0009ae9ff81934b2531ee6f047c); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal783aa0009ae9ff81934b2531ee6f047c)): ?>
<?php $component = $__componentOriginal783aa0009ae9ff81934b2531ee6f047c; ?>
<?php unset($__componentOriginal783aa0009ae9ff81934b2531ee6f047c); ?>
<?php endif; ?></span>
                <?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['d' => 'M4 6h16M4 12h16M4 18h16']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['d' => 'M4 6h16M4 12h16M4 18h16']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </button>
    </header>

    <main class="flex-1 px-4 py-4" id="main">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($u && $u->pref('lite') === null): ?>
            <div x-data="{ show: false }" x-init="show = ((navigator.deviceMemory || 4) <= 1 || (navigator['connection'] && navigator['connection'].saveData)) && !localStorage.getItem('khota-lite-asked')" x-show="show" x-cloak
                 class="mb-3 bg-gold-soft text-gold-ink rounded-btn p-3 text-sm flex items-center">
                <span class="flex-1">الموبايل ده إمكانياته بسيطة — تشغّل «الوضع الخفيف»؟</span>
                <?php ($unread = $u->unreadNotifications()->count()); ?>
            <a class="min-h-[44px] flex items-center px-3 rounded-btn <?php echo e($unread ? 'bg-mint text-accent font-bold' : 'bg-paper'); ?>" href="<?php echo e(route('notifications')); ?>">التنبيهات <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($unread): ?>(<?php echo e(ar($unread)); ?>)<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?></a>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($u->hasRole('teacher')): ?><a class="min-h-[44px] flex items-center px-3 rounded-btn bg-paper" href="<?php echo e(route('halaqa.parents')); ?>">أولياء أمور حلقتي</a><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <div class="col-span-2"><div class="text-xs text-muted mb-1">شكل التطبيق</div><?php if (isset($component)) { $__componentOriginal4c9b1e33e47ca4e88aa729e1c009542a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal4c9b1e33e47ca4e88aa729e1c009542a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.theme-switch','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('theme-switch'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal4c9b1e33e47ca4e88aa729e1c009542a)): ?>
<?php $attributes = $__attributesOriginal4c9b1e33e47ca4e88aa729e1c009542a; ?>
<?php unset($__attributesOriginal4c9b1e33e47ca4e88aa729e1c009542a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal4c9b1e33e47ca4e88aa729e1c009542a)): ?>
<?php $component = $__componentOriginal4c9b1e33e47ca4e88aa729e1c009542a; ?>
<?php unset($__componentOriginal4c9b1e33e47ca4e88aa729e1c009542a); ?>
<?php endif; ?></div>
            <form method="POST" action="<?php echo e(route('prefs.hijri')); ?>"><?php echo csrf_field(); ?><button class="w-full min-h-[44px] flex items-center px-3 rounded-btn bg-paper">التاريخ: <?php echo e($u->pref('hijri') ? 'هجري' : 'ميلادي'); ?></button></form>
            <form method="POST" action="<?php echo e(route('prefs.lite')); ?>"><?php echo csrf_field(); ?><button class="font-bold text-accent min-h-[40px] px-2">شغّله</button></form>
                <button type="button" class="min-h-[40px] px-2" x-on:click="localStorage.setItem('khota-lite-asked', '1'); show = false">لا</button>
            </div>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(session('status')): ?>
            <div role="status" class="mb-3 bg-mint text-accent rounded-btn px-4 py-3 text-sm"><?php echo e(session('status')); ?></div>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        <?php echo e($slot ?? ''); ?>

        <?php echo $__env->yieldContent('content'); ?>
        <?php if (isset($component)) { $__componentOriginalfa955b52b21425590ed53615b684bf62 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalfa955b52b21425590ed53615b684bf62 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.az-footer','data' => ['class' => 'mt-6']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('az-footer'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['class' => 'mt-6']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalfa955b52b21425590ed53615b684bf62)): ?>
<?php $attributes = $__attributesOriginalfa955b52b21425590ed53615b684bf62; ?>
<?php unset($__attributesOriginalfa955b52b21425590ed53615b684bf62); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalfa955b52b21425590ed53615b684bf62)): ?>
<?php $component = $__componentOriginalfa955b52b21425590ed53615b684bf62; ?>
<?php unset($__componentOriginalfa955b52b21425590ed53615b684bf62); ?>
<?php endif; ?>
    </main>

    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($child): ?>
        <?php ($tabs = [
            ['map', 'السور', 'app.map', 'M4 5h6v6H4zM14 5h6v6h-6zM4 15h6v4H4zM14 15h6v4h-6z'],
            ['mushaf', 'المصحف', 'app.mushaf', 'M3 4h7a2 2 0 0 1 2 2v14a2 2 0 0 0-2-2H3zM21 4h-7a2 2 0 0 0-2 2v14a2 2 0 0 1 2-2h7z'],
            ['tasmee', 'تسميع', 'app.tasmee', 'M12 3a3 3 0 0 1 3 3v6a3 3 0 0 1-6 0V6a3 3 0 0 1 3-3zM5 11a7 7 0 0 0 14 0M12 18v3'],
            ['eval', 'التقييم', 'app.eval', 'M4 20V10M10 20V4M16 20v-7M22 20H2'],
        ]); ?>
        <?php if (isset($component)) { $__componentOriginale9bc60fe7fd292ff9d7847a0341f23d7 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale9bc60fe7fd292ff9d7847a0341f23d7 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.player','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('player'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale9bc60fe7fd292ff9d7847a0341f23d7)): ?>
<?php $attributes = $__attributesOriginale9bc60fe7fd292ff9d7847a0341f23d7; ?>
<?php unset($__attributesOriginale9bc60fe7fd292ff9d7847a0341f23d7); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale9bc60fe7fd292ff9d7847a0341f23d7)): ?>
<?php $component = $__componentOriginale9bc60fe7fd292ff9d7847a0341f23d7; ?>
<?php unset($__componentOriginale9bc60fe7fd292ff9d7847a0341f23d7); ?>
<?php endif; ?>
        <nav class="grid grid-cols-4 bg-surface border-t border-line px-1.5 pt-1.5 pb-2.5 sticky bottom-0 z-20" aria-label="التنقل">
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $tabs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$k, $label, $route, $icon]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(Route::has($route)): ?>
                <a href="<?php echo e(route($route, $child)); ?>" wire:navigate aria-label="<?php echo e($label); ?>" <?php if($tab === $k): ?> aria-current="page" <?php endif; ?>
                   class="min-h-[52px] rounded-btn flex flex-col items-center justify-center <?php echo e($tab === $k ? 'bg-mint text-accent' : 'text-muted'); ?>">
                    <?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['d' => $icon]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['d' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($icon)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
                    <span class="text-xs font-bold mt-0.5"><?php echo e($label); ?></span>
                </a>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </nav>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</div>


<div x-show="sheet" x-cloak class="fixed top-0 bottom-0 left-0 right-0 z-40 bg-ink bg-opacity-40" @click="sheet = false"></div>
<div x-show="sheet" x-cloak role="dialog" aria-modal="true" aria-label="اختار الطفل"
     class="fixed bottom-0 left-0 right-0 z-50 bg-surface rounded-t-2xl max-h-[85vh] overflow-y-auto max-w-[640px] mx-auto pb-6"
     @keydown.escape.window="sheet = false">
    <div class="w-10 h-1.5 bg-line rounded-full mx-auto mt-2.5 mb-2"></div>
    <div class="px-4">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $switcher; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $group): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <div class="text-sm font-bold text-muted mt-3 mb-1.5"><?php echo e($group['label']); ?></div>
            <div class="space-y-1">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $group['children']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <a href="<?php echo e(Route::has('app.map') ? route('app.map', $c) : '#'); ?>" class="flex items-center min-h-[52px] px-2 rounded-btn <?php echo e($child && $child->id === $c->id ? 'bg-mint' : 'hover:bg-paper'); ?>">
                        <span class="w-9 h-9 rounded-full bg-gold text-on-gold flex items-center justify-center font-bold ml-3"><?php echo e($c->initial()); ?></span>
                        <span class="flex-1 min-w-0"><span class="block font-bold truncate"><?php echo e($c->name); ?></span><span class="block text-xs text-muted truncate"><?php echo e($c->subtitle()); ?></span></span>
                    </a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <div class="text-sm text-muted py-4">مفيش أطفال مربوطين بحسابك لسه.</div>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        <div class="border-t border-line mt-4 pt-3 grid grid-cols-2 gap-2 text-sm">
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($child && Route::has('app.plan')): ?><a class="min-h-[44px] flex items-center px-3 rounded-btn bg-paper" href="<?php echo e(route('app.plan', $child)); ?>">خطة النهارده والهدف</a><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($child): ?><a class="min-h-[44px] flex items-center px-3 rounded-btn bg-paper" href="<?php echo e(route('app.reports', $child)); ?>">التقارير الأسبوعية</a><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($child && $u->can('viewDeeds', $child)): ?><a class="min-h-[44px] flex items-center px-3 rounded-btn bg-paper" href="<?php echo e(route('app.deeds', $child)); ?>">طاعات <?php echo e(explode(' ', $child->name)[0]); ?></a><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($child && $u->can('setGoal', $child)): ?><button type="button" class="min-h-[44px] flex items-center px-3 rounded-btn bg-mint text-accent font-bold" x-on:click="sheet = false; Livewire.dispatch('open-goal', { child: <?php echo e($child->id); ?> })">حدد هدف لـ<?php echo e(explode(' ', $child->name)[0]); ?></button><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($child && Route::has('kid.enter') && \App\Policies\ChildPolicy::guardianLink($u, $child)): ?><a class="min-h-[44px] flex items-center px-3 rounded-btn bg-paper" href="<?php echo e(route('kid.enter', $child)); ?>">افتح بستان <?php echo e($child->name); ?></a><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($u->hasRole('teacher')): ?>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $u->halaqat()->where('active', true)->get(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $h): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <a class="min-h-[44px] flex items-center px-3 rounded-btn bg-paper" href="<?php echo e(route('attendance.sheet', $h)); ?>">حضور <?php echo e($h->name); ?></a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                <a class="min-h-[44px] flex items-center px-3 rounded-btn bg-paper" href="<?php echo e(route('app.recordings')); ?>">تسجيلات البيت</a>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($child && \App\Policies\ChildPolicy::guardianLink($u, $child)): ?><a class="min-h-[44px] flex items-center px-3 rounded-btn bg-paper" href="<?php echo e(route('app.record', $child)); ?>">سجّل تسميع من البيت</a><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($u->hasRole('parent') && Route::has('parent.home')): ?><a class="min-h-[44px] flex items-center px-3 rounded-btn bg-paper" href="<?php echo e(route('parent.home')); ?>">أولادي</a><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($u->hasAnyRole(['owner', 'admin', 'supervisor'])): ?><a class="min-h-[44px] flex items-center px-3 rounded-btn bg-paper" href="<?php echo e(route('admin.dashboard')); ?>">لوحة الإدارة</a><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(Route::has('help')): ?><a class="min-h-[44px] flex items-center px-3 rounded-btn bg-paper" href="<?php echo e(route('help', ['screen' => $tab ?? 'home'])); ?>">إزاي أستخدم الشاشة دي</a><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <form method="POST" action="<?php echo e(route('prefs.lite')); ?>"><?php echo csrf_field(); ?><button class="w-full min-h-[44px] flex items-center px-3 rounded-btn bg-paper">وضع خفيف: <?php echo e($u->pref('lite') ? 'شغال' : 'مقفول'); ?></button></form>
            <button type="button" data-install hidden class="min-h-[44px] flex items-center px-3 rounded-btn bg-mint text-accent font-bold" onclick="window.khotaDoInstall()">ثبّت التطبيق على الموبايل</button>
            <a class="min-h-[44px] flex items-center px-3 rounded-btn bg-paper" href="<?php echo e(route('password.change')); ?>">كلمة السر</a>
            <form method="POST" action="<?php echo e(route('logout')); ?>"><?php echo csrf_field(); ?><button class="w-full min-h-[44px] flex items-center px-3 rounded-btn bg-paper text-red">خروج</button></form>
        </div>
    </div>
</div>
<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(auth()->guard()->check()): ?>
    <?php
$__split = function ($name, $params = []) {
    return [$name, $params];
};
[$__name, $__params] = $__split('app.goal-wizard', []);

$__key = null;

$__key ??= \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::generateKey('lw-3811575033-0', $__key);

$__html = app('livewire')->mount($__name, $__params, $__key);

echo $__html;

unset($__html);
unset($__key);
unset($__name);
unset($__params);
unset($__split);
if (isset($__slots)) unset($__slots);
?>
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
<?php if (isset($component)) { $__componentOriginal7cfab914afdd05940201ca0b2cbc009b = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal7cfab914afdd05940201ca0b2cbc009b = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.toast','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('toast'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal7cfab914afdd05940201ca0b2cbc009b)): ?>
<?php $attributes = $__attributesOriginal7cfab914afdd05940201ca0b2cbc009b; ?>
<?php unset($__attributesOriginal7cfab914afdd05940201ca0b2cbc009b); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal7cfab914afdd05940201ca0b2cbc009b)): ?>
<?php $component = $__componentOriginal7cfab914afdd05940201ca0b2cbc009b; ?>
<?php unset($__componentOriginal7cfab914afdd05940201ca0b2cbc009b); ?>
<?php endif; ?>
</body>
</html>
<?php /**PATH /home/test.khota.app/app/resources/views/layouts/app.blade.php ENDPATH**/ ?>