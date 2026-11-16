{{-- Teacher/parent mobile shell (UI contract): deep header (current child), scroll main, 4-item bottom nav, child switcher sheet. --}}
@php
    $u = auth()->user();
    $child = $child ?? null;
    $tab = $tab ?? null;
    $switcher = $u ? \App\Services\ChildSwitcher::groups($u) : [];
    $chip = $child ? app(\App\Services\ChildSummary::class)->memorisedSurahs($child) : null;
@endphp
<!doctype html>
<html lang="ar" dir="rtl" data-lite="{{ auth()->user()?->pref('lite') ? 1 : 0 }}" data-lite-pref="{{ auth()->user()?->pref('lite') === null ? '' : (auth()->user()->pref('lite') ? 1 : 0) }}" data-audio-cap="{{ (int) $settings->get('audio_offline_cap_mb', 150) }}"{!! \App\Support\Theme::attr() !!}>
<head>
    <meta charset="utf-8">
    <x-theme-head />
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#123B2E">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="khota-rp" content="{{ json_encode((object) (auth()->user()?->pref('repeat_pause') ?? [])) }}">
    <title>{{ $title ?? \App\Services\Brand::name() }} · {{ $settings->get('dar_name') }}</title>
    <link rel="preload" href="/fonts/cairo/cairo-arabic-400-normal.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/fonts/cairo/cairo-arabic-700-normal.woff2" as="font" type="font/woff2" crossorigin>
    @if (! empty($quranFont))
        <link rel="preload" href="/fonts/amiri-quran.woff2" as="font" type="font/woff2" crossorigin>
    @endif
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="apple-touch-icon" href="{{ \App\Services\Brand::icon('apple-touch-icon') }}">
    @stack('head')
    {{-- UPDATE-03 W8 performance gate: the heavy Mushaf fonts (Digital Khatt 218 KB, KFGQPC up to 1.1 MB — never subset, EULA) only on good
         connections; 2G/3G, data-saver or «وضع خفيف» → the light fallbacks (Amiri Quran + text). Hidden elements never download fonts. --}}
    @include('layouts.partials.lite-auto')
    <script>(function () { try { var d = document.documentElement; /* UPDATE-06 W1: rich Quran fonts ONLY from the downloaded pack (never pulled automatically) */ if (localStorage.getItem('khota-pack') === '{{ config('quran-pack.version') }}' && d.dataset.lite !== '1' && localStorage.getItem('khota-lite') !== '1') d.classList.add('fx-rich'); } catch (e) {} })();</script>
    @livewireScriptConfig
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php
    // UPDATE-06 W2: the daily screens of my learners, warmed into the offline cache while online
    $warmUrls = [];
    if (! empty($switcher)) {
        foreach (collect($switcher)->flatMap(fn ($g) => $g['children'])->unique('id')->take(6) as $wc) {
            foreach (['app.plan', 'app.map', 'app.mushaf', 'app.tasmee', 'app.tasmeeat'] as $wr) {
                if (\Illuminate\Support\Facades\Route::has($wr)) { $warmUrls[] = route($wr, $wc, false); }
            }
        }
    }
@endphp
<body data-warm="{{ json_encode($warmUrls) }}" class="bg-paper text-ink {{ ! empty($compact) ? 'khota-compact' : '' }}" x-data="{ sheet: false }" x-on:khota-open-sheet.window="sheet = true">
@php
    // UPDATE-03 W7 shell (design/Main.png + Tablet.png): light header + child chips; phone bottom nav (5, raised «سمّع»);
    // ≥ 600 px a 112 px side rail; content never hidden behind the fixed nav.
    $selfMe = $u ? \App\Services\Individual\IndividualAccount::selfChild($u) : null;
    $tabRoute = ['plan' => 'app.plan', 'map' => 'app.map', 'mushaf' => 'app.mushaf', 'tasmee' => 'app.tasmee', 'eval' => 'app.eval'][$tab ?? ''] ?? 'app.plan';
    $chips = collect($switcher ?? [])->flatMap(fn ($g) => $g['children'])->unique('id')->values();
    $navItems = $child ? [
        ['plan', 'الرئيسية', route('app.plan', $child), 'M3 11l9-8 9 8M5 9.5V21h5v-6h4v6h5V9.5'],
        ['map', 'السور', route('app.map', $child), 'M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z'],
        ['tasmee', 'سمّع', route('app.tasmee', $child), 'M12 3a3 3 0 0 1 3 3v6a3 3 0 0 1-6 0V6a3 3 0 0 1 3-3zM5 11a7 7 0 0 0 14 0M12 18v3'],
        ['mushaf', 'المصحف', route('app.mushaf', $child), 'M3 5h7a2 2 0 0 1 2 2v13a2 2 0 0 0-2-2H3zM21 5h-7a2 2 0 0 0-2 2v13a2 2 0 0 1 2-2h7z'],
        ['eval', 'التقييم', route('app.eval', $child), 'M4 20V10M10 20V4M16 20v-7M22 20H2'],
    ] : [];
    $meIcon = 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21a8 8 0 0 1 16 0';
    $unreadN = $u ? $u->unreadNotifications()->count() : 0;
@endphp
@if ($navItems)
    {{-- tablet / desktop rail --}}
    <nav data-khota-rail class="hidden sm:flex fixed top-0 bottom-0 right-0 z-30 w-[112px] bg-deep text-on-deep flex-col items-center py-5" aria-label="التنقل">
        <a href="{{ route('home') }}" class="w-[64px] h-[64px] rounded-[20px] bg-gold text-on-gold flex items-center justify-center text-[30px] font-bold mb-6" aria-label="خُطى">خُ</a>
        @foreach ($navItems as [$k, $label, $href, $icon])
            <a href="{{ $href }}" wire:navigate aria-label="{{ $label }}" @if (($tab ?? '') === $k) aria-current="page" @endif
               class="w-[92px] min-h-[88px] mb-2 rounded-[20px] flex flex-col items-center justify-center {{ ($tab ?? '') === $k ? 'bg-white bg-opacity-10 font-bold' : 'opacity-80 hover:opacity-100' }}">
                <x-icon :d="$icon" class="w-8 h-8" /><span class="text-[15px] mt-1">{{ $label }}</span></a>
        @endforeach
        <span class="flex-1"></span>
        @if ($selfMe)
            <a href="{{ route('me') }}" class="w-[92px] min-h-[88px] rounded-[20px] flex flex-col items-center justify-center {{ ($tab ?? '') === 'me' ? 'bg-white bg-opacity-10 font-bold' : 'opacity-80' }}"><x-icon :d="$meIcon" class="w-8 h-8" /><span class="text-[15px] mt-1">حسابي</span></a>
        @else
            <button type="button" @click="sheet = true" class="w-[92px] min-h-[88px] rounded-[20px] flex flex-col items-center justify-center opacity-80"><x-icon :d="$meIcon" class="w-8 h-8" /><span class="text-[15px] mt-1">حسابي</span></button>
        @endif
    </nav>
@endif
<div class="min-h-screen flex flex-col {{ $navItems ? 'sm:pr-[112px]' : '' }}">
<div class="w-full flex-1 flex flex-col {{ ! empty($wide) ? 'max-w-[760px] lg:max-w-[1180px]' : 'max-w-[760px] lg:max-w-[1120px]' }} mx-auto">
    {{-- UPDATE-04 W1: the Mushaf (compact) has its own one-row top bar — no greeting / chips here --}}
    <header class="px-4 pt-4 pb-1 {{ ! empty($compact) ? 'hidden' : '' }}">
        {{-- UPDATE-08 W0: «رجوع» on every screen except the home roots; home + Mushaf always one tap away --}}
        @php($isRoot = request()->routeIs('app.plan', 'parent.home', 'app.home', 'home', 'me'))
        <div class="flex items-start justify-between">
            @unless ($isRoot)<x-back class="ml-3" :home="$child ? route('app.plan', $child) : route('home')" />@endunless
            <div class="min-w-0 flex-1">
                <div class="text-[15px] text-muted">أهلًا بيك</div>
                <div class="text-[24px] font-bold leading-tight truncate">{{ $u?->name ?? \App\Services\Brand::name() }}</div>
            </div>
            <div class="flex items-center flex-shrink-0">
                <x-sync-chip class="ml-2" />
                @unless ($navItems)
                    <a href="{{ route('home') }}" class="w-12 h-12 rounded-[16px] bg-surface border border-line flex items-center justify-center ml-2" aria-label="الرئيسية"><x-icon d="M3 11l9-8 9 8M5 9.5V21h5v-6h4v6h5V9.5" class="w-[24px] h-[24px]" /></a>
                    <a href="{{ route('public.mushaf') }}" class="w-12 h-12 rounded-[16px] bg-surface border border-line flex items-center justify-center ml-2" aria-label="المصحف"><x-icon d="M3 5h7a2 2 0 0 1 2 2v13a2 2 0 0 0-2-2H3zM21 5h-7a2 2 0 0 0-2 2v13a2 2 0 0 1 2-2h7z" class="w-[24px] h-[24px]" /></a>
                @endunless
                <a href="{{ route('notifications') }}" class="relative w-12 h-12 rounded-[16px] bg-surface border border-line flex items-center justify-center" aria-label="التنبيهات{{ $unreadN ? ' ('.$unreadN.' جديدة)' : '' }}">
                    <x-icon d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9M10.3 21a1.94 1.94 0 0 0 3.4 0" class="w-[26px] h-[26px]" />
                    @if ($unreadN)<span class="absolute -top-1 -left-1 min-w-[22px] h-[22px] px-1 rounded-full bg-red text-white text-xs font-bold flex items-center justify-center">{{ ar($unreadN) }}</span>@endif
                </a>
                <button type="button" class="w-12 h-12 rounded-[16px] bg-surface border border-line flex items-center justify-center mr-2" @click="sheet = true" aria-haspopup="dialog" aria-label="القائمة">
                    <x-icon d="M4 6h16M4 12h16M4 18h16" class="w-[26px] h-[26px]" /></button>
            </div>
        </div>
        @if ($chips->count() > 1 || ($u && \App\Policies\ChildPolicy::canAddChildren($u) && ! $selfMe))
            <div class="flex items-center overflow-x-auto -mx-1 mt-3 pb-1" role="list" aria-label="الأطفال">
                @foreach ($chips as $c)
                    @php($on = $child && $child->id === $c->id)
                    <a role="listitem" href="{{ Route::has($tabRoute) ? route($tabRoute, $c) : route('app.map', $c) }}" @if ($on) aria-current="true" @endif
                       class="mx-1 flex-shrink-0 h-[48px] pr-1.5 pl-4 rounded-full flex items-center font-bold text-[16px] {{ $on ? 'bg-deep text-on-deep' : 'bg-surface border-[1.5px] border-pill-line text-ink' }}">
                        <span class="w-9 h-9 rounded-full {{ $on ? 'bg-gold text-on-gold' : 'bg-mint text-accent' }} flex items-center justify-center ml-2 text-[15px]">{{ $c->initial() }}</span>{{ $u && (int) $c->self_user_id === (int) $u->id ? 'أنا' : explode(' ', $c->name)[0] }}</a>
                @endforeach
                @if ($u && \App\Policies\ChildPolicy::canAddChildren($u) && ! $selfMe && Route::has('parent.children.new'))
                    <a href="{{ route('parent.children.new') }}" class="mx-1 flex-shrink-0 w-12 h-12 rounded-full border-2 border-dashed border-pill-line flex items-center justify-center text-[24px] text-muted" aria-label="أضف طفل">+</a>
                @endif
            </div>
        @endif
    </header>

    <main class="flex-1 px-4 pt-2 pb-32 sm:pb-8" id="main">
        @if ($u && $u->pref('lite') === null)
            {{-- UPDATE-06 W4: it is already ON by itself on this device — say so once, one tap to turn it off --}}
            <div x-data="{ show: false }" x-init="show = document.documentElement.dataset.liteAuto === '1' && !localStorage.getItem('khota-lite-asked')" x-show="show" x-cloak
                 class="mb-3 bg-gold-soft text-gold-ink rounded-btn p-3 text-sm flex items-center">
                <span class="flex-1">شغّلنا «الوضع الخفيف» لوحده عشان الموبايل ده يبقى أسرع ويصرف نت أقل.</span>
                <button type="button" class="font-bold text-accent min-h-[48px] px-2" x-on:click="localStorage.setItem('khota-lite-asked', '1'); show = false">تمام</button>
                <form method="POST" action="{{ route('prefs.lite') }}">@csrf<input type="hidden" name="on" value="0"><button class="min-h-[48px] px-2" x-on:click="localStorage.setItem('khota-lite-asked', '1')">اقفله</button></form>
            </div>
        @endif
        @if (session('status'))
            <div role="status" class="mb-3 bg-mint text-accent rounded-btn px-4 py-3 text-sm">{{ session('status') }}</div>
        @endif
        {{ $slot ?? '' }}
        @yield('content')
        <x-az-footer class="mt-6" />
    </main>
</div>
    @if ($navItems)
        {{-- UPDATE-05 W6: one player across screens (wire:navigate on the nav keeps it playing) --}}
        @if (! empty($compact))<x-sync-chip :floating="true" />@endif
        @persist('player')
            <x-player />
        @endpersist
        {{-- phone bottom nav: 5 items, «سمّع» raised in the centre --}}
        <nav data-khota-nav class="sm:hidden fixed bottom-0 inset-x-0 z-30 bg-surface border-t border-line grid grid-cols-5 items-end px-1 pt-1 {{ ! empty($compact) ? 'khota-nav-compact' : 'pb-2' }}" style="padding-bottom: max(env(safe-area-inset-bottom), {{ ! empty($compact) ? '2px' : '8px' }})" aria-label="التنقل">
            @foreach ([$navItems[0], $navItems[1], $navItems[2], $navItems[3]] as $i => [$k, $label, $href, $icon])
                @if ($i === 2)
                    <a href="{{ $href }}" wire:navigate aria-label="{{ $label }}" @if (($tab ?? '') === $k) aria-current="page" @endif class="flex flex-col items-center -mt-7">
                        <span class="w-16 h-16 rounded-full bg-deep text-on-deep flex items-center justify-center border-4 border-paper shadow-md"><x-icon :d="$icon" class="w-8 h-8" /></span>
                        <span class="text-[13px] font-bold mt-0.5">{{ $label }}</span></a>
                @else
                    <a href="{{ $href }}" wire:navigate aria-label="{{ $label }}" @if (($tab ?? '') === $k) aria-current="page" @endif class="min-h-[60px] flex flex-col items-center justify-center">
                        <span class="w-14 h-9 rounded-full flex items-center justify-center {{ ($tab ?? '') === $k ? 'bg-mint text-accent' : 'text-muted' }}"><x-icon :d="$icon" class="w-[26px] h-[26px]" /></span>
                        <span class="text-[13px] {{ ($tab ?? '') === $k ? 'font-bold text-accent' : 'text-muted' }}">{{ $label }}</span></a>
                @endif
            @endforeach
            @if ($selfMe)
                <a href="{{ route('me') }}" class="min-h-[60px] flex flex-col items-center justify-center {{ ($tab ?? '') === 'me' ? 'text-accent font-bold' : 'text-muted' }}"><span class="w-14 h-9 rounded-full flex items-center justify-center {{ ($tab ?? '') === 'me' ? 'bg-mint' : '' }}"><x-icon :d="$meIcon" class="w-[26px] h-[26px]" /></span><span class="text-[13px]">حسابي</span></a>
            @else
                <button type="button" @click="sheet = true" class="min-h-[60px] flex flex-col items-center justify-center text-muted"><span class="w-14 h-9 flex items-center justify-center"><x-icon :d="$meIcon" class="w-[26px] h-[26px]" /></span><span class="text-[13px]">حسابي</span></button>
            @endif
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
                        <span class="flex-1 min-w-0"><span class="block font-bold truncate">{{ (int) $c->self_user_id === (int) $u->id ? 'أنا — '.$c->name : $c->name }}</span><span class="block text-xs text-muted truncate">{{ (int) $c->self_user_id === (int) $u->id ? (\App\Services\Individual\IndividualAccount::isMemberSelf($u) ? 'ملفي — خاص بيا' : 'حفظي') : $c->subtitle() }}</span></span>
                    </a>
                @endforeach
            </div>
        @empty
            <div class="text-sm text-muted py-4">مفيش أطفال مربوطين بحسابك لسه.</div>
        @endforelse
        <div class="border-t border-line mt-4 pt-3 grid grid-cols-2 gap-2 text-sm">
            @if ($child && Route::has('app.plan'))<a class="min-h-[48px] flex items-center px-3 rounded-btn bg-paper" href="{{ route('app.plan', $child) }}">خطة النهارده والهدف</a>@endif
            @if ($child)<a class="min-h-[48px] flex items-center px-3 rounded-btn bg-paper" href="{{ route('app.reports', $child) }}">التقارير الأسبوعية</a>@endif
            @if ($child && Route::has('app.medals'))<a class="min-h-[48px] flex items-center px-3 rounded-btn bg-paper" href="{{ route('app.medals', $child) }}">🏅 الأوسمة والشهادات</a>@endif
            @if ($child && $u->can('viewDeeds', $child))<a class="min-h-[48px] flex items-center px-3 rounded-btn bg-paper" href="{{ route('app.deeds', $child) }}">طاعات {{ explode(' ', $child->name)[0] }}</a>@endif
            @if ($child && $u->can('setGoal', $child))<a href="{{ route('app.plan.setup', $child->id) }}" wire:navigate class="min-h-[48px] flex items-center px-3 rounded-btn bg-mint text-accent font-bold">حدد هدف لـ{{ explode(' ', $child->name)[0] }}</a>@endif
            <a class="min-h-[48px] flex items-center px-3 rounded-btn bg-paper" href="{{ route('feedback.show', ['from' => request()->getRequestUri()]) }}">📩 اقتراح / شكوى / مشكلة</a>
            @if ($child && \App\Services\Kid\KidAccount::canManage($u, $child))<a class="min-h-[48px] flex items-center px-3 rounded-btn bg-paper" href="{{ route('app.kid-account', $child) }}">👧 حساب لـ{{ explode(' ', $child->name)[0] }}</a>@endif
            @if ($child && Route::has('kid.enter') && \App\Policies\ChildPolicy::guardianLink($u, $child) && (! $child->self_user_id || ($child->prefs['garden'] ?? false)))<a class="min-h-[48px] flex items-center px-3 rounded-btn bg-paper" href="{{ route('kid.enter', $child) }}">افتح بستان {{ $child->name }}</a>@endif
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
            <form method="POST" action="{{ route('prefs.lite') }}">@csrf<button class="w-full min-h-[48px] flex items-center px-3 rounded-btn bg-paper" x-data x-text="'وضع خفيف: ' + (document.documentElement.dataset.lite === '1' ? (document.documentElement.dataset.liteAuto ? 'شغال تلقائي' : 'شغال') : 'مقفول')">وضع خفيف: {{ $u->pref('lite') ? 'شغال' : 'مقفول' }}</button>@if ($u->pref('lite') === null)<input type="hidden" name="on" x-data :value="document.documentElement.dataset.lite === '1' ? 0 : 1">@endif</form>
            <x-data-saver class="col-span-2" />
            <button type="button" data-install hidden class="min-h-[48px] flex items-center px-3 rounded-btn bg-mint text-accent font-bold" onclick="window.khotaDoInstall()">ثبّت التطبيق على الموبايل</button>
            @if (\App\Services\Individual\IndividualAccount::selfChild($u))<a class="min-h-[48px] flex items-center px-3 rounded-btn bg-mint text-accent font-bold" href="{{ route('me') }}">حسابي</a>
            @elseif (Route::has('me.start'))<a class="min-h-[48px] flex items-center px-3 rounded-btn bg-mint text-accent font-bold" href="{{ route('me.start') }}">احفظ معاهم — ملفي أنا</a>@endif
            @php($pendingV = \App\Livewire\App\Tasmeeat::pendingCount($u))
            <a class="min-h-[48px] flex items-center px-3 rounded-btn {{ $pendingV ? 'bg-gold-soft text-gold-ink font-bold' : 'bg-paper' }}" href="{{ route('tasmeeat.inbox') }}">🎙 التسميعات @if ($pendingV)· محتاج مراجعة ({{ ar($pendingV) }})@endif</a>
            <a class="min-h-[48px] flex items-center px-3 rounded-btn bg-paper" href="{{ route('reminders') }}">🔔 التذكير</a>
            <a class="min-h-[48px] flex items-center px-3 rounded-btn bg-paper" href="{{ route('password.change') }}">كلمة السر</a>
            <a class="min-h-[48px] flex items-center px-3 rounded-btn bg-paper" href="{{ route('privacy') }}">الخصوصية والشروط</a>
            <a class="min-h-[48px] flex items-center px-3 rounded-btn bg-paper text-red" href="{{ route('legal.delete') }}">حذف الحساب</a>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="w-full min-h-[48px] flex items-center px-3 rounded-btn bg-paper text-red">خروج</button></form>
        </div>
    </div>
</div>
@auth
    {{-- UPDATE-07 W3: «حدد هدف» is the «خطة الحفظ» screen (/app/{child}/plan-setup); the old modal wizard is gone --}}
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
