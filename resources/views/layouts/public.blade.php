{{-- UPDATE-03 W3: public shell (Mushaf for everyone). Product name + «دخول»; AZ credit + dedication in the footer. noindex. --}}
<!doctype html>
<html lang="ar" dir="rtl" data-lite="0" data-audio-cap="{{ (int) $settings->get('audio_offline_cap_mb', 150) }}"{!! \App\Support\Theme::attr() !!}>
<head>
    <meta charset="utf-8">
    <x-theme-head />
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#123B2E">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="khota-rp" content="{{ json_encode((object) ([])) }}">
    <script>try { if (localStorage.getItem('khota-lite') === '1') document.documentElement.dataset.lite = '1' } catch (e) {}
    window.khotaLite = function (on) { try { localStorage.setItem('khota-lite', on ? '1' : '0') } catch (e) {} };</script>
    <title>{{ $title ?? 'المصحف' }} · {{ \App\Services\Brand::name() }}</title>
    <link rel="preload" href="/fonts/cairo/cairo-arabic-400-normal.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="apple-touch-icon" href="{{ \App\Services\Brand::icon('apple-touch-icon') }}">
    {{-- UPDATE-03 W8 performance gate: the heavy Mushaf fonts (Digital Khatt 218 KB, KFGQPC up to 1.1 MB — never subset, EULA) only on good
         connections; 2G/3G, data-saver or «وضع خفيف» → the light fallbacks (Amiri Quran + text). Hidden elements never download fonts. --}}
    <script>(function () { try { var d = document.documentElement; /* UPDATE-06 W1: rich Quran fonts ONLY from the downloaded pack (never pulled automatically) */ if (localStorage.getItem('khota-pack') === '{{ config('quran-pack.version') }}' && d.dataset.lite !== '1' && localStorage.getItem('khota-lite') !== '1') d.classList.add('fx-rich'); } catch (e) {} })();</script>
    @livewireScriptConfig
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-paper text-ink">
<div class="min-h-screen flex flex-col max-w-[640px] lg:max-w-[1180px] mx-auto">
    <header class="bg-deep text-on-deep flex items-center px-4 min-h-[60px]">
        <a href="{{ route('public.mushaf') }}" class="flex-1"><x-wordmark :size="24" color="#F7F5EF" :with-dar="false" /></a>
        <x-theme-switch class="ml-2 hidden sm:flex" />
        @auth
            <a href="{{ route('home') }}" class="min-h-[48px] px-4 rounded-btn bg-surface text-ink font-bold flex items-center">حسابي</a>
        @else
            <a href="{{ route('login') }}" class="min-h-[48px] px-4 rounded-btn bg-surface text-ink font-bold flex items-center">دخول</a>
        @endauth
    </header>
    <main class="flex-1 px-4 py-4">
        {{ $slot ?? '' }}
        <x-theme-switch class="mt-6 sm:hidden" />
        <div class="text-center mt-3" x-data="{ on: document.documentElement.dataset.lite === '1' }">
            <button type="button" class="min-h-[48px] px-4 rounded-btn bg-surface border border-pill-line text-sm font-bold" :aria-pressed="on ? 'true' : 'false'"
                x-on:click="on = !on; document.documentElement.dataset.lite = on ? '1' : '0'; window.khotaLite && window.khotaLite(on)"
                x-text="'وضع خفيف (للموبايلات البسيطة): ' + (on ? 'شغال' : 'مقفول')"></button>
        </div>
        @if (Route::has('signup.show'))<p class="text-center text-xs text-muted mt-4"><a class="underline" href="{{ route('signup.show') }}">ابدأ لوحدك: احفظ وتابع نفسك (مجاني)</a></p>@endif
        <x-az-footer class="mt-2" />
    </main>
    <x-player />
</div>
<x-toast />
</body>
</html>
