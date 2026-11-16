<!doctype html>
<html lang="ar" dir="rtl"{!! \App\Support\Theme::attr() !!}>
<head>
    <meta charset="utf-8">
    <x-theme-head />
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#123B2E">
    <title>@yield('title', \App\Services\Brand::name()) · {{ $settings->get('dar_name') }}</title>
    <link rel="preload" href="/fonts/cairo/cairo-arabic-400-normal.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/fonts/cairo/cairo-arabic-700-normal.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="apple-touch-icon" href="{{ \App\Services\Brand::icon('apple-touch-icon') }}">
    <link rel="icon" href="{{ \App\Services\Brand::icon('favicon-32') }}" type="image/png">
    @vite(['resources/css/app.css'])
    <meta name="csrf-token" content="{{ csrf_token() }}">
    {{-- UPDATE-02 ADD1: keep the form's token fresh while the page stays open (every 10 min + when the tab comes back) --}}
    <script>(function(){var last=Date.now();function r(){last=Date.now();fetch('/csrf-token',{credentials:'same-origin',headers:{Accept:'application/json'}}).then(function(x){return x.ok?x.json():null}).then(function(j){if(!j)return;var m=document.querySelector('meta[name=csrf-token]');if(m)m.content=j.token;document.querySelectorAll('input[name=_token]').forEach(function(i){i.value=j.token})}).catch(function(){})}setInterval(r,600000);document.addEventListener('visibilitychange',function(){if(document.visibilityState==='visible'&&Date.now()-last>600000)r()})})();</script>
</head>
<body class="bg-paper text-ink min-h-screen flex flex-col">
    <main class="flex-1 flex flex-col items-center justify-center px-4 py-8">
        <div class="w-full @hasSection('wide') max-w-3xl @else max-w-sm @endif">
            <div class="flex flex-col items-center mb-6 text-center">
                @if ($logo = $settings->get('dar_logo'))
                    <img src="{{ route('dar.logo') }}" alt="" width="64" height="64" class="mb-3 rounded-full">
                @endif
                <x-wordmark :size="30" :with-dar="false" />
                <div class="mt-2 text-sm text-muted">{{ \App\Services\Brand::tagline() }}</div>
                <div class="mt-1 text-base font-bold">{{ $settings->get('dar_name') }}</div>
            </div>
            @if (session('status_warn'))<div class="mb-3 bg-gold-soft text-gold-ink rounded-btn p-3 text-sm font-bold" role="alert">{{ session('status_warn') }}</div>@endif
            @if (session('status'))<div class="mb-3 bg-mint text-accent rounded-btn p-3 text-sm font-bold" role="status">{{ session('status') }}</div>@endif
            @yield('content')
        </div>
    </main>
    <div class="text-center text-xs"><a href="{{ route('privacy') }}" class="text-muted underline">الخصوصية</a> · <a href="{{ route('terms') }}" class="text-muted underline">الشروط</a> · <a href="{{ route('legal.delete') }}" class="text-muted underline">حذف الحساب</a> · <a href="{{ route('contact') }}" class="text-muted underline">تواصل معنا</a> · <a href="{{ route('about') }}" class="text-muted underline">عن {{ \App\Services\Brand::name() }}</a></div>
    <x-az-footer />
</body>
</html>
