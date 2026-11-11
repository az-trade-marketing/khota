
<?php ($kid = $kid ?? \App\Models\Child::find(session('kid_child_id'))); ?>
<!doctype html>
<html lang="ar" dir="rtl" data-lite="0" data-audio-cap="<?php echo e((int) $settings->get('audio_offline_cap_mb', 150)); ?>"<?php echo \App\Support\Theme::attr(); ?>>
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
    <meta name="theme-color" content="#1E6B47">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <title>بستان <?php echo e($kid?->name); ?> · <?php echo e(\App\Services\Brand::name()); ?></title>
    <link rel="preload" href="/fonts/ibm-plex-sans-arabic-400.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/fonts/ibm-plex-sans-arabic-600.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="apple-touch-icon" href="<?php echo e(\App\Services\Brand::icon('apple-touch-icon')); ?>">
    <?php echo \Livewire\Mechanisms\FrontendAssets\FrontendAssets::scriptConfig(); ?>

    <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css', 'resources/js/app.js']); ?>
</head>
<body class="bg-garden-bg text-ink">
<div class="min-h-screen flex flex-col max-w-[640px] mx-auto">
    <main class="flex-1 px-[18px] py-6">
        <?php echo e($slot ?? ''); ?>

        <?php echo $__env->yieldContent('content'); ?>
        <?php if (isset($component)) { $__componentOriginal4c9b1e33e47ca4e88aa729e1c009542a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal4c9b1e33e47ca4e88aa729e1c009542a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.theme-switch','data' => ['class' => 'mt-6']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('theme-switch'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['class' => 'mt-6']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal4c9b1e33e47ca4e88aa729e1c009542a)): ?>
<?php $attributes = $__attributesOriginal4c9b1e33e47ca4e88aa729e1c009542a; ?>
<?php unset($__attributesOriginal4c9b1e33e47ca4e88aa729e1c009542a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal4c9b1e33e47ca4e88aa729e1c009542a)): ?>
<?php $component = $__componentOriginal4c9b1e33e47ca4e88aa729e1c009542a; ?>
<?php unset($__componentOriginal4c9b1e33e47ca4e88aa729e1c009542a); ?>
<?php endif; ?>
        <form method="POST" action="<?php echo e(route('kid.exit')); ?>" class="mt-6 text-center" x-data="{ ask: false }"><?php echo csrf_field(); ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(session('kid_via') === 'parent'): ?>
                <div x-show="ask" x-cloak class="mb-2"><input type="password" name="password" placeholder="كلمة سر ولي الأمر" class="min-h-[44px] rounded-btn border border-pill-line px-3" dir="ltr"></div>
                <button type="button" x-show="!ask" x-on:click="ask = true" class="text-xs text-muted underline">خروج من وضع الطفل</button>
                <button x-show="ask" class="text-xs text-accent font-bold underline">رجوع لحساب ولي الأمر</button>
            <?php else: ?>
                <button class="text-xs text-muted underline">خروج</button>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </form>
        <?php if (isset($component)) { $__componentOriginalfa955b52b21425590ed53615b684bf62 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalfa955b52b21425590ed53615b684bf62 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.az-footer','data' => ['class' => 'mt-2']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('az-footer'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['class' => 'mt-2']); ?>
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
    <nav class="grid grid-cols-3 bg-surface border-t border-line px-1.5 pt-1.5 pb-2.5 sticky bottom-0 z-20" aria-label="التنقل">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = [['kid.garden', 'البستان', 'M12 22V12M12 12C12 7 8 4 4 4c0 5 3 8 8 8zM12 12c0-5 4-8 8-8 0 5-3 8-8 8z'], ['kid.plan', 'خطتي', 'M9 11l3 3 8-8M4 6h4M4 12h4M4 18h16'], ['kid.mushaf', 'المصحف', 'M3 4h7a2 2 0 0 1 2 2v14a2 2 0 0 0-2-2H3zM21 4h-7a2 2 0 0 0-2 2v14a2 2 0 0 1 2-2h7z']]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$r, $l, $i]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <a href="<?php echo e(route($r)); ?>" class="min-h-[52px] rounded-btn flex flex-col items-center justify-center <?php echo e(request()->routeIs($r) ? 'bg-mint text-accent' : 'text-muted'); ?>"><?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['d' => $i]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['d' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($i)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?><span class="text-xs font-bold mt-0.5"><?php echo e($l); ?></span></a>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </nav>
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
<?php /**PATH /home/test.khota.app/app/resources/views/layouts/kid.blade.php ENDPATH**/ ?>