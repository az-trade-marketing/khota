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
    <title><?php echo $__env->yieldContent('title', \App\Services\Brand::name()); ?> · <?php echo e($settings->get('dar_name')); ?></title>
    <link rel="preload" href="/fonts/ibm-plex-sans-arabic-400.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/fonts/ibm-plex-sans-arabic-600.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="apple-touch-icon" href="<?php echo e(\App\Services\Brand::icon('apple-touch-icon')); ?>">
    <link rel="icon" href="<?php echo e(\App\Services\Brand::icon('favicon-32')); ?>" type="image/png">
    <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css']); ?>
</head>
<body class="bg-paper text-ink min-h-screen flex flex-col">
    <main class="flex-1 flex flex-col items-center justify-center px-4 py-8">
        <div class="w-full max-w-sm">
            <div class="flex flex-col items-center mb-6 text-center">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($logo = $settings->get('dar_logo')): ?>
                    <img src="<?php echo e(route('dar.logo')); ?>" alt="" width="64" height="64" class="mb-3 rounded-full">
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                <?php if (isset($component)) { $__componentOriginal783aa0009ae9ff81934b2531ee6f047c = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal783aa0009ae9ff81934b2531ee6f047c = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.wordmark','data' => ['size' => 30,'withDar' => false]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('wordmark'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['size' => 30,'with-dar' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(false)]); ?>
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
                <div class="mt-2 text-sm text-muted"><?php echo e(\App\Services\Brand::tagline()); ?></div>
                <div class="mt-1 text-base font-bold"><?php echo e($settings->get('dar_name')); ?></div>
            </div>
            <?php echo $__env->yieldContent('content'); ?>
        </div>
    </main>
    <div class="text-center text-xs"><a href="<?php echo e(route('privacy')); ?>" class="text-muted underline">خصوصية بيانات الأطفال</a> · <a href="<?php echo e(route('about')); ?>" class="text-muted underline">عن <?php echo e(\App\Services\Brand::name()); ?></a></div>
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
</body>
</html>
<?php /**PATH /home/test.khota.app/app/resources/views/layouts/guest.blade.php ENDPATH**/ ?>