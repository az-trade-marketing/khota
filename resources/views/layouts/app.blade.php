{{-- Teacher/parent mobile shell (UI contract): deep header (current child), scroll main, 4-item bottom nav, child switcher sheet. --}}
@php
    $u = auth()->user();
    $child = $child ?? null;
    $tab = $tab ?? null;
    $switcher = $u ? \App\Services\ChildSwitcher::groups($u) : [];
    $chip = $child ? app(\App\Services\ChildSummary::class)->memorisedSurahs($child) : null;
@endphp
<!doctype html>
<html lang="ar" dir="rtl" data-lite="{{ auth()->user()?->pref('lite') ? 1 : 0 }}" data-audio-cap="{{ (int) $settings->get('audio_offline_cap_mb', 150) }}"{!! \App\Support\Theme::attr() !!}>
<head>
    <meta charset="utf-8">
    <x-theme-head />
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#123B2E">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? \App\Services\Brand::name() }} · {{ $settings->get('dar_name') }}</title>
    <link rel="preload" href="/fonts/cairo/cairo-arabic-400-normal.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/fonts/cairo/cairo-arabic-700-normal.woff2" as="font" type="font/woff2" crossorigin>
    @if (! empty($quranFont))
        <link rel="preload" href="/fonts/amiri-quran.woff2" as="font" type="font/woff2" crossorigin>
    @endif
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="apple-touch-icon" href="{{ \App\Services\Brand::icon('apple-touch-icon') }}">
    @stack('head')
    @livewireScriptConfig
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-paper text-ink" x-data="{ sheet: false }">
<div class="min-h-screen flex flex-col {{ ! empty($wide) ? 'max-w-[640px] lg:max-w-[1180px]' : 'max-w-[640px]' }} mx-auto bg-paper">
    <header class="bg-deep text-on-deep px-5 pt-[18px] pb-3 sticky top-0 z-20">
        <button type="button" class="w-full flex items-center text-right" @click="sheet = true" aria-haspopup="dialog" aria-label="اختيار الطفل والقائمة">
            @if ($child)
                <span class="w-[46px] h-[46px] rounded-full bg-gold text-on-gold flex items-center justify-center font-bold text-xl flex-shrink-0 ml-3">{{ $child->initial() }}</span>
                <span class="flex flex-col flex-1 min-w-0">
                    <span class="text-lg font-bold truncate">{{ $child->name }}</span>
                    <span class="text-[13px] text-head-sub truncate">{{ $child->subtitle() }}</span>
                </span>
                <span class="flex flex-col items-center bg-green rounded-btn px-2.5 py-1.5 flex-shrink-0 mr-2">
                    <span class="text-lg font-bold leading-6">{{ ar($chip ?? 0) }}</span>
                    <span class="text-[11px] text-head-sub">سورة</span>
                </span>
            @else
                <span class="flex-1"><x-wordmark :size="24" color="#F7F5EF" /></span>
                <x-icon d="M4 6h16M4 12h16M4 18h16" />
            @endif
        </button>
    </header>

    <main class="flex-1 px-4 py-4" id="main">
        @if ($u && $u->pref('lite') === null)
            <div x-data="{ show: false }" x-init="show = ((navigator.deviceMemory || 4) <= 1 || (navigator['connection'] && navigator['connection'].saveData)) && !localStorage.getItem('khota-lite-asked')" x-show="show" x-cloak
                 class="mb-3 bg-gold-soft text-gold-ink rounded-btn p-3 text-sm flex items-center">
                <span class="flex-1">الموبايل ده إمكانياته بسيطة — تشغّل «الوضع الخفيف»؟</span>
                @php($unread = $u->unreadNotifications()->count())
            <a class="min-h-[48px] flex items-center px-3 rounded-btn {{ $unread ? 'bg-mint text-accent font-bold' : 'bg-paper' }}" href="{{ route('notifications') }}">التنبيهات @if ($unread)({{ ar($unread) }})@endif</a>
            @if ($u->hasRole('teacher'))<a class="min-h-[48px] flex items-center px-3 rounded-btn bg-paper" href="{{ route('halaqa.parents') }}">أولياء أمور حلقتي</a>@endif
            <x-group-switcher class="col-span-2" />
            <div class="col-span-2"><div class="text-xs text-muted mb-1">شكل التطبيق</div><x-theme-switch /></div>
            <form method="POST" action="{{ route('prefs.hijri') }}">@csrf<button class="w-full min-h-[48px] flex items-center px-3 rounded-btn bg-paper">التاريخ: {{ $u->pref('hijri') ? 'هجري' : 'ميلادي' }}</button></form>
            <form method="POST" action="{{ route('prefs.lite') }}">@csrf<button class="font-bold text-accent min-h-[48px] px-2">شغّله</button></form>
                <button type="button" class="min-h-[48px] px-2" x-on:click="localStorage.setItem('khota-lite-asked', '1'); show = false">لا</button>
            </div>
        @endif
        @if (session('status'))
            <div role="status" class="mb-3 bg-mint text-accent rounded-btn px-4 py-3 text-sm">{{ session('status') }}</div>
        @endif
        {{ $slot ?? '' }}
        @yield('content')
        <x-az-footer class="mt-6" />
    </main>

    @if ($child)
        @php($tabs = [
            ['map', 'السور', 'app.map', 'M4 5h6v6H4zM14 5h6v6h-6zM4 15h6v4H4zM14 15h6v4h-6z'],
            ['mushaf', 'المصحف', 'app.mushaf', 'M3 4h7a2 2 0 0 1 2 2v14a2 2 0 0 0-2-2H3zM21 4h-7a2 2 0 0 0-2 2v14a2 2 0 0 1 2-2h7z'],
            ['tasmee', 'تسميع', 'app.tasmee', 'M12 3a3 3 0 0 1 3 3v6a3 3 0 0 1-6 0V6a3 3 0 0 1 3-3zM5 11a7 7 0 0 0 14 0M12 18v3'],
            ['eval', 'التقييم', 'app.eval', 'M4 20V10M10 20V4M16 20v-7M22 20H2'],
        ])
        <x-player />
        <nav class="grid grid-cols-4 bg-surface border-t border-line px-1.5 pt-1.5 pb-2.5 sticky bottom-0 z-20" aria-label="التنقل">
            @foreach ($tabs as [$k, $label, $route, $icon])
                @if (Route::has($route))
                <a href="{{ route($route, $child) }}" wire:navigate aria-label="{{ $label }}" @if ($tab === $k) aria-current="page" @endif
                   class="min-h-[52px] rounded-btn flex flex-col items-center justify-center {{ $tab === $k ? 'bg-mint text-accent' : 'text-muted' }}">
                    <x-icon :d="$icon" />
                    <span class="text-xs font-bold mt-0.5">{{ $label }}</span>
                </a>
                @endif
            @endforeach
        </nav>
    @endif
</div>

{{-- Child switcher + menu sheet --}}
<div x-show="sheet" x-cloak class="fixed top-0 bottom-0 left-0 right-0 z-40 bg-ink bg-opacity-40" @click="sheet = false"></div>
<div x-show="sheet" x-cloak role="dialog" aria-modal="true" aria-label="اختار الطفل"
     class="fixed bottom-0 left-0 right-0 z-50 bg-surface rounded-t-2xl max-h-[85vh] overflow-y-auto max-w-[640px] mx-auto pb-6"
     @keydown.escape.window="sheet = false">
    <div class="w-10 h-1.5 bg-line rounded-full mx-auto mt-2.5 mb-2"></div>
    <div class="px-4">
        @forelse ($switcher as $group)
            <div class="text-sm font-bold text-muted mt-3 mb-1.5">{{ $group['label'] }}</div>
            <div class="space-y-1">
                @foreach ($group['children'] as $c)
                    <a href="{{ Route::has('app.map') ? route('app.map', $c) : '#' }}" class="flex items-center min-h-[52px] px-2 rounded-btn {{ $child && $child->id === $c->id ? 'bg-mint' : 'hover:bg-paper' }}">
                        <span class="w-9 h-9 rounded-full bg-gold text-on-gold flex items-center justify-center font-bold ml-3">{{ $c->initial() }}</span>
                        <span class="flex-1 min-w-0"><span class="block font-bold truncate">{{ $c->name }}</span><span class="block text-xs text-muted truncate">{{ $c->subtitle() }}</span></span>
                    </a>
                @endforeach
            </div>
        @empty
            <div class="text-sm text-muted py-4">مفيش أطفال مربوطين بحسابك لسه.</div>
        @endforelse
        <div class="border-t border-line mt-4 pt-3 grid grid-cols-2 gap-2 text-sm">
            @if ($child && Route::has('app.plan'))<a class="min-h-[48px] flex items-center px-3 rounded-btn bg-paper" href="{{ route('app.plan', $child) }}">خطة النهارده والهدف</a>@endif
            @if ($child)<a class="min-h-[48px] flex items-center px-3 rounded-btn bg-paper" href="{{ route('app.reports', $child) }}">التقارير الأسبوعية</a>@endif
            @if ($child && $u->can('viewDeeds', $child))<a class="min-h-[48px] flex items-center px-3 rounded-btn bg-paper" href="{{ route('app.deeds', $child) }}">طاعات {{ explode(' ', $child->name)[0] }}</a>@endif
            @if ($child && $u->can('setGoal', $child))<button type="button" class="min-h-[48px] flex items-center px-3 rounded-btn bg-mint text-accent font-bold" x-on:click="sheet = false; Livewire.dispatch('open-goal', { child: {{ $child->id }} })">حدد هدف لـ{{ explode(' ', $child->name)[0] }}</button>@endif
            @if ($child && Route::has('kid.enter') && \App\Policies\ChildPolicy::guardianLink($u, $child))<a class="min-h-[48px] flex items-center px-3 rounded-btn bg-paper" href="{{ route('kid.enter', $child) }}">افتح بستان {{ $child->name }}</a>@endif
            @if ($u->hasRole('teacher'))
                @foreach ($u->halaqat()->where('active', true)->get() as $h)
                    <a class="min-h-[48px] flex items-center px-3 rounded-btn bg-paper" href="{{ route('attendance.sheet', $h) }}">حضور {{ $h->name }}</a>
                @endforeach
                <a class="min-h-[48px] flex items-center px-3 rounded-btn bg-paper" href="{{ route('app.recordings') }}">تسجيلات البيت</a>
            @endif
            @if ($child && \App\Policies\ChildPolicy::guardianLink($u, $child))<a class="min-h-[48px] flex items-center px-3 rounded-btn bg-paper" href="{{ route('app.record', $child) }}">سجّل تسميع من البيت</a>@endif
            @if ($u->hasRole('parent') && Route::has('parent.home'))<a class="min-h-[48px] flex items-center px-3 rounded-btn bg-paper" href="{{ route('parent.home') }}">أولادي</a>@endif
            @if ($u->hasAnyRole(['owner', 'admin', 'supervisor']))<a class="min-h-[48px] flex items-center px-3 rounded-btn bg-paper" href="{{ route('admin.dashboard') }}">لوحة الإدارة</a>@endif
            @if (Route::has('help'))<a class="min-h-[48px] flex items-center px-3 rounded-btn bg-paper" href="{{ route('help', ['screen' => $tab ?? 'home']) }}">إزاي أستخدم الشاشة دي</a>@endif
            <form method="POST" action="{{ route('prefs.lite') }}">@csrf<button class="w-full min-h-[48px] flex items-center px-3 rounded-btn bg-paper">وضع خفيف: {{ $u->pref('lite') ? 'شغال' : 'مقفول' }}</button></form>
            <button type="button" data-install hidden class="min-h-[48px] flex items-center px-3 rounded-btn bg-mint text-accent font-bold" onclick="window.khotaDoInstall()">ثبّت التطبيق على الموبايل</button>
            @if (\App\Services\Individual\IndividualAccount::selfChild($u))<a class="min-h-[48px] flex items-center px-3 rounded-btn bg-mint text-accent font-bold" href="{{ route('me') }}">حسابي</a>@endif
            <a class="min-h-[48px] flex items-center px-3 rounded-btn bg-paper" href="{{ route('reminders') }}">🔔 التذكير</a>
            <a class="min-h-[48px] flex items-center px-3 rounded-btn bg-paper" href="{{ route('password.change') }}">كلمة السر</a>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="w-full min-h-[48px] flex items-center px-3 rounded-btn bg-paper text-red">خروج</button></form>
        </div>
    </div>
</div>
@auth
    <livewire:app.goal-wizard />
    @if (request()->boolean('goal') && isset($child) && $child instanceof \App\Models\Child)
        {{-- UPDATE-02 W1 onboarding step 3: open «حدد هدف» right after the prior balance --}}
        <script>document.addEventListener('livewire:initialized', () => Livewire.dispatch('open-goal', { child: {{ (int) $child->id }} }));</script>
    @endif
    @auth
        <x-tour :role="auth()->user()->hasRole('teacher') ? 'teacher' : (auth()->user()->hasRole('parent') ? 'parent' : 'admin')" />
    @endauth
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
