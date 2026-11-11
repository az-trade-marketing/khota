<!doctype html>
<html lang="ar" dir="rtl"<?php echo \App\Support\Theme::attr(); ?>>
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
    <title><?php echo e($title ?? 'لوحة الإدارة'); ?> · <?php echo e(\App\Services\Brand::name()); ?></title>
    <link rel="preload" href="/fonts/ibm-plex-sans-arabic-400.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/fonts/ibm-plex-sans-arabic-600.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="apple-touch-icon" href="<?php echo e(\App\Services\Brand::icon('apple-touch-icon')); ?>">
    <?php echo \Livewire\Mechanisms\FrontendAssets\FrontendAssets::scriptConfig(); ?>

    <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css', 'resources/js/app.js']); ?>
</head>
<body class="bg-paper text-ink min-h-screen" x-data="{ nav: false }">
<?php ($navGroups = \App\Support\Nav::admin(auth()->user())); ?>
<div class="lg:flex min-h-screen">
    
    <aside class="bg-deep text-on-deep w-64 flex-shrink-0 fixed top-0 bottom-0 right-0 z-40 overflow-y-auto hidden lg:block lg:static"
           :class="{ '!block': nav }">
        <div class="px-5 pt-5 pb-3 border-b border-white border-opacity-10">
            <?php if (isset($component)) { $__componentOriginal783aa0009ae9ff81934b2531ee6f047c = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal783aa0009ae9ff81934b2531ee6f047c = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.wordmark','data' => ['size' => 24,'color' => '#F7F5EF','withDar' => false]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('wordmark'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['size' => 24,'color' => '#F7F5EF','with-dar' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(false)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal783aa0009ae9ff81934b2531ee6f047c)): ?>
<?php $attributes = $__attributesOriginal783aa0009ae9ff81934b2531ee6f047c; ?>
<?php unset($__attributesOriginal783aa0009ae9ff81934b2531ee6f047c); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal783aa0009ae9ff81934b2531ee6f047c)): ?>
<?php $component = $__componentOriginal783aa0009ae9ff81934b2531ee6f047c; ?>
<?php unset($__componentOriginal783aa0009ae9ff81934b2531ee6f047c); ?>
<?php endif; ?>
            <div class="text-sm text-head-sub mt-1"><?php echo e($settings->get('dar_name')); ?></div>
        </div>
        <nav class="py-3" aria-label="القائمة">
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $navGroups; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $g): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="px-5 pt-3 pb-1 text-xs text-head-sub"><?php echo e($g['label']); ?></div>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $g['items']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $it): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php ($on = request()->routeIs($it['route'].'*')); ?>
                    <a href="<?php echo e(route($it['route'])); ?>" wire:navigate.hover
                       class="flex items-center mx-2 px-3 min-h-[44px] rounded-btn text-[15px] <?php echo e($on ? 'bg-surface bg-opacity-10 font-bold text-white' : 'text-white text-opacity-90 hover:bg-surface hover:bg-opacity-5'); ?>">
                        <?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['d' => $it['icon'],'size' => 19,'class' => 'ml-3 flex-shrink-0 opacity-90']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['d' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($it['icon']),'size' => 19,'class' => 'ml-3 flex-shrink-0 opacity-90']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?><?php echo e($it['label']); ?>

                    </a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </nav>
        <div class="px-4 pt-3"><?php if (isset($component)) { $__componentOriginal4c9b1e33e47ca4e88aa729e1c009542a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal4c9b1e33e47ca4e88aa729e1c009542a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.theme-switch','data' => ['dark' => true]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('theme-switch'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['dark' => true]); ?>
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
        <div class="px-5 py-4 border-t border-white border-opacity-10 text-sm">
            <div class="font-bold"><?php echo e(auth()->user()->name); ?></div>
            <div class="text-head-sub text-xs"><?php echo e(auth()->user()->roleLabel()); ?></div>
            <div class="mt-3 flex items-center space-x-reverse space-x-3">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(auth()->user()->hasAnyRole(['teacher', 'parent'])): ?>
                    <a href="<?php echo e(route('app.home')); ?>" class="underline text-white">التطبيق</a>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                <a href="<?php echo e(route('password.change')); ?>" class="underline text-white">كلمة السر</a>
                <a href="<?php echo e(route('guide.pdf', 'admin')); ?>" target="_blank" class="underline text-white">الدليل</a>
                <form method="POST" action="<?php echo e(route('logout')); ?>" class="inline"><?php echo csrf_field(); ?><button class="underline text-white">خروج</button></form>
            </div>
        </div>
    </aside>
    <div x-show="nav" x-cloak class="fixed top-0 bottom-0 left-0 right-0 bg-ink bg-opacity-40 z-30 lg:hidden" @click="nav = false"></div>

    <div class="flex-1 min-w-0 flex flex-col">
        <header class="bg-surface border-b border-line h-14 flex items-center px-4 lg:px-8">
            <button class="lg:hidden w-11 h-11 -mr-2 ml-2 flex items-center justify-center rounded-btn" @click="nav = true" aria-label="القائمة">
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
            </button>
            <h1 class="text-lg font-bold flex-1 truncate"><?php echo e($title ?? 'لوحة الإدارة'); ?></h1>
            <?php echo e($actions ?? ''); ?>

            <?php ($unread = auth()->user()->unreadNotifications()->count()); ?>
            <a href="<?php echo e(route('notifications')); ?>" class="min-h-[44px] px-3 flex items-center rounded-btn text-sm <?php echo e($unread ? 'bg-mint text-accent font-bold' : 'text-muted'); ?>" aria-label="التنبيهات"><?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['d' => 'M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9M13.7 21a2 2 0 0 1-3.4 0','size' => 20,'class' => 'ml-1']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['d' => 'M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9M13.7 21a2 2 0 0 1-3.4 0','size' => 20,'class' => 'ml-1']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?> <?php echo e($unread ? ar($unread) : ''); ?></a>
        </header>
        <main class="flex-1 p-4 lg:p-8 max-w-[1280px] w-full">
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(session('status')): ?>
                <div role="status" class="mb-4 bg-mint text-accent rounded-btn px-4 py-3 text-sm"><?php echo e(session('status')); ?></div>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <?php echo e($slot ?? ''); ?>

            <?php echo $__env->yieldContent('content'); ?>
        </main>
        <?php if (isset($component)) { $__componentOriginalfa955b52b21425590ed53615b684bf62 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalfa955b52b21425590ed53615b684bf62 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.az-footer','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('az-footer'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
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
    </div>
</div>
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
<?php /**PATH /home/test.khota.app/app/resources/views/layouts/admin.blade.php ENDPATH**/ ?>