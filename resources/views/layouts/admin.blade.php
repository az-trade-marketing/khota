<!doctype html>
<html lang="ar" dir="rtl"{!! \App\Support\Theme::attr() !!}>
<head>
    <meta charset="utf-8">
    <x-theme-head />
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#123B2E">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'لوحة الإدارة' }} · {{ \App\Services\Brand::name() }}</title>
    <link rel="preload" href="/fonts/cairo/cairo-arabic-400-normal.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/fonts/cairo/cairo-arabic-700-normal.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="apple-touch-icon" href="{{ \App\Services\Brand::icon('apple-touch-icon') }}">
    @livewireScriptConfig
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-paper text-ink min-h-screen" x-data="{ nav: false }">
@php($navGroups = \App\Support\Nav::admin(auth()->user()))
<div class="lg:flex min-h-screen">
    {{-- Sidebar: fixed on desktop, drawer < 1024px --}}
    <aside class="bg-deep text-on-deep w-64 flex-shrink-0 fixed top-0 bottom-0 right-0 z-40 overflow-y-auto hidden lg:block lg:static"
           :class="{ '!block': nav }">
        <div class="px-5 pt-5 pb-3 border-b border-white border-opacity-10">
            <x-wordmark :size="24" color="#F7F5EF" :with-dar="false" />
            <div class="text-sm text-head-sub mt-1">{{ $settings->get('dar_name') }}</div>
            <x-group-switcher :dark="true" class="mt-3" />
        </div>
        <nav class="py-3" aria-label="القائمة">
            @foreach ($navGroups as $g)
                <div class="px-5 pt-3 pb-1 text-xs text-head-sub">{{ $g['label'] }}</div>
                @foreach ($g['items'] as $it)
                    @php($on = request()->routeIs($it['route'].'*'))
                    <a href="{{ route($it['route']) }}" wire:navigate.hover
                       class="flex items-center mx-2 px-3 min-h-[44px] rounded-btn text-[15px] {{ $on ? 'bg-surface bg-opacity-10 font-bold text-white' : 'text-white text-opacity-90 hover:bg-surface hover:bg-opacity-5' }}">
                        <x-icon :d="$it['icon']" :size="19" class="ml-3 flex-shrink-0 opacity-90" />{{ $it['label'] }}
                    </a>
                @endforeach
            @endforeach
        </nav>
        <div class="px-4 pt-3"><x-theme-switch :dark="true" /></div>
        <div class="px-5 py-4 border-t border-white border-opacity-10 text-sm">
            <div class="font-bold">{{ auth()->user()->name }}</div>
            <div class="text-head-sub text-xs">{{ auth()->user()->roleLabel() }}</div>
            <div class="mt-3 flex items-center space-x-reverse space-x-3">
                @if (auth()->user()->hasAnyRole(['teacher', 'parent']))
                    <a href="{{ route('app.home') }}" class="underline text-white">التطبيق</a>
                @endif
                <a href="{{ route('password.change') }}" class="underline text-white">كلمة السر</a>
                <a href="{{ route('guide.pdf', 'admin') }}" target="_blank" class="underline text-white">الدليل</a>
                <form method="POST" action="{{ route('logout') }}" class="inline">@csrf<button class="underline text-white">خروج</button></form>
            </div>
        </div>
    </aside>
    <div x-show="nav" x-cloak class="fixed top-0 bottom-0 left-0 right-0 bg-ink bg-opacity-40 z-30 lg:hidden" @click="nav = false"></div>

    <div class="flex-1 min-w-0 flex flex-col">
        <header class="bg-surface border-b border-line h-14 flex items-center px-4 lg:px-8">
            <button class="lg:hidden w-11 h-11 -mr-2 ml-2 flex items-center justify-center rounded-btn" @click="nav = true" aria-label="القائمة">
                <x-icon d="M4 6h16M4 12h16M4 18h16" />
            </button>
            <h1 class="text-lg font-bold flex-1 truncate">{{ $title ?? 'لوحة الإدارة' }}</h1>
            {{ $actions ?? '' }}
            @php($unread = auth()->user()->unreadNotifications()->count())
            <a href="{{ route('notifications') }}" class="min-h-[44px] px-3 flex items-center rounded-btn text-sm {{ $unread ? 'bg-mint text-accent font-bold' : 'text-muted' }}" aria-label="التنبيهات"><x-icon d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9M13.7 21a2 2 0 0 1-3.4 0" :size="20" class="ml-1" /> {{ $unread ? ar($unread) : '' }}</a>
        </header>
        <main class="flex-1 p-4 lg:p-8 max-w-[1280px] w-full">
            @if (session('status'))
                <div role="status" class="mb-4 bg-mint text-accent rounded-btn px-4 py-3 text-sm">{{ session('status') }}</div>
            @endif
            {{ $slot ?? '' }}
            @yield('content')
        </main>
        <x-az-footer />
    </div>
</div>
@auth
    @if (auth()->user()->isAdmin())
        <x-tour role="admin" />
    @endif
@endauth
{{-- UPDATE-03 W5: a reminder arriving while the app is open → banner (+ chime played by app.js) --}}
<div x-data="{ show: false, d: {} }" x-on:khota-reminder.window="d = $event.detail; show = true; setTimeout(() => show = false, 12000)" x-show="show" x-cloak
     class="fixed top-2 inset-x-2 z-[80] max-w-md mx-auto bg-deep text-on-deep rounded-card shadow-lg p-3 flex items-start" role="status" aria-live="polite">
    <span class="text-2xl ml-2" aria-hidden="true">🔔</span>
    <span class="flex-1 text-sm leading-6"><b x-text="d.title"></b><br><span x-text="d.body"></span></span>
    <a :href="d.url" class="min-h-[44px] px-3 rounded-btn bg-gold text-on-gold font-bold flex items-center mr-2">افتح</a>
    <button type="button" class="min-h-[44px] px-2" x-on:click="show = false" aria-label="إغلاق">✕</button>
</div>
<x-toast />
</body>
</html>
