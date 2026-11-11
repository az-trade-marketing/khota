<!doctype html>
<html lang="ar" dir="rtl"{!! \App\Support\Theme::attr() !!}>
<head>
    <meta charset="utf-8">
    <x-theme-head />
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#123B2E">
    <title>@yield('title', \App\Services\Brand::name()) · {{ $settings->get('dar_name') }}</title>
    <link rel="preload" href="/fonts/ibm-plex-sans-arabic-400.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/fonts/ibm-plex-sans-arabic-600.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="apple-touch-icon" href="{{ \App\Services\Brand::icon('apple-touch-icon') }}">
    <link rel="icon" href="{{ \App\Services\Brand::icon('favicon-32') }}" type="image/png">
    @vite(['resources/css/app.css'])
</head>
<body class="bg-paper text-ink min-h-screen flex flex-col">
    <main class="flex-1 flex flex-col items-center justify-center px-4 py-8">
        <div class="w-full max-w-sm">
            <div class="flex flex-col items-center mb-6 text-center">
                @if ($logo = $settings->get('dar_logo'))
                    <img src="{{ route('dar.logo') }}" alt="" width="64" height="64" class="mb-3 rounded-full">
                @endif
                <x-wordmark :size="30" :with-dar="false" />
                <div class="mt-2 text-sm text-muted">{{ \App\Services\Brand::tagline() }}</div>
                <div class="mt-1 text-base font-bold">{{ $settings->get('dar_name') }}</div>
            </div>
            @yield('content')
        </div>
    </main>
    <div class="text-center text-xs"><a href="{{ route('privacy') }}" class="text-muted underline">خصوصية بيانات الأطفال</a> · <a href="{{ route('about') }}" class="text-muted underline">عن {{ \App\Services\Brand::name() }}</a></div>
    <x-az-footer />
</body>
</html>
