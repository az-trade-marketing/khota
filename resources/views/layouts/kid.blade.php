{{-- Child view shell: garden background, 4-item nav (UPDATE-08 W4 + «سمّع»). No peers, no admin links (CLAUDE.md §3). --}}
@php($kid = $kid ?? \App\Models\Child::find(session('kid_child_id')))
<!doctype html>
<html lang="ar" dir="rtl" data-lite="0" data-audio-cap="{{ (int) $settings->get('audio_offline_cap_mb', 150) }}"{!! \App\Support\Theme::attr() !!}>
<head>
    <meta charset="utf-8">
    <x-theme-head />
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#1E6B47">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="khota-rp" content="{{ json_encode((object) ((session('kid_child_id') ? (\App\Models\Child::find(session('kid_child_id'))?->prefs['repeat_pause'] ?? []) : []))) }}">
    <title>بستان {{ $kid?->name }} · {{ \App\Services\Brand::name() }}</title>
    <link rel="preload" href="/fonts/cairo/cairo-arabic-400-normal.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/fonts/cairo/cairo-arabic-700-normal.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="apple-touch-icon" href="{{ \App\Services\Brand::icon('apple-touch-icon') }}">
    {{-- UPDATE-03 W8 performance gate: the heavy Mushaf fonts (Digital Khatt 218 KB, KFGQPC up to 1.1 MB — never subset, EULA) only on good
         connections; 2G/3G, data-saver or «وضع خفيف» → the light fallbacks (Amiri Quran + text). Hidden elements never download fonts. --}}
    @include('layouts.partials.lite-auto')
    <script>(function () { try { var d = document.documentElement; /* UPDATE-06 W1: rich Quran fonts ONLY from the downloaded pack (never pulled automatically) */ if (localStorage.getItem('khota-pack') === '{{ config('quran-pack.version') }}' && d.dataset.lite !== '1' && localStorage.getItem('khota-lite') !== '1') d.classList.add('fx-rich'); } catch (e) {} })();</script>
    @livewireScriptConfig
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-garden-bg text-ink">
<div class="min-h-screen flex flex-col max-w-[640px] mx-auto">
    <main class="flex-1 px-[18px] py-6">
        {{ $slot ?? '' }}
        @yield('content')
        <x-theme-switch class="mt-6" />
        <form method="POST" action="{{ route('kid.exit') }}" class="mt-6 text-center" x-data="{ ask: false }">@csrf
            @if (session('kid_via') === 'parent')
                <div x-show="ask" x-cloak class="mb-2"><input type="password" name="password" placeholder="كلمة سر ولي الأمر" class="min-h-[48px] rounded-btn border border-pill-line px-3" dir="ltr"></div>
                <button type="button" x-show="!ask" x-on:click="ask = true" class="text-xs text-muted underline">خروج من وضع الطفل</button>
                <button x-show="ask" class="text-xs text-accent font-bold underline">رجوع لحساب ولي الأمر</button>
            @else
                <button class="text-xs text-muted underline">خروج</button>
            @endif
        </form>
        <x-az-footer class="mt-2" :kid="true" />
    </main>
    <x-player />
    {{-- UPDATE-09 W4: no tour carousel --}}
    <nav class="grid grid-cols-4 bg-surface border-t border-line px-1.5 pt-1.5 pb-2.5 sticky bottom-0 z-20" aria-label="التنقل">
        @foreach ([['kid.home', 'النهارده', 'M12 4V2M12 22v-2M4 12H2M22 12h-2M5.6 5.6 4.2 4.2M19.8 19.8l-1.4-1.4M5.6 18.4l-1.4 1.4M19.8 4.2l-1.4 1.4M12 16a4 4 0 1 0 0-8 4 4 0 0 0 0 8z'], ['kid.garden', 'البستان', 'M12 22V12M12 12C12 7 8 4 4 4c0 5 3 8 8 8zM12 12c0-5 4-8 8-8 0 5-3 8-8 8z'], ['kid.mushaf', 'المصحف', 'M3 4h7a2 2 0 0 1 2 2v14a2 2 0 0 0-2-2H3zM21 4h-7a2 2 0 0 0-2 2v14a2 2 0 0 1 2-2h7z'], ['kid.voice', 'سمّع', 'M12 3a3 3 0 0 1 3 3v6a3 3 0 0 1-6 0V6a3 3 0 0 1 3-3zM5 11a7 7 0 0 0 14 0M12 18v3']] as [$r, $l, $i])
            <a href="{{ route($r) }}" class="min-h-[52px] rounded-btn flex flex-col items-center justify-center {{ request()->routeIs($r) ? 'bg-mint text-accent' : 'text-muted' }}"><x-icon :d="$i" /><span class="text-xs font-bold mt-0.5">{{ $l }}</span></a>
        @endforeach
    </nav>
</div>
<x-toast />
</body>
</html>
