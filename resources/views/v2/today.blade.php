{{-- UPDATE-09 W1 «النهارده» (board V2Today): ONE hero card with ONE button «ابدأ»; the review card; yesterday; a help line. --}}
@extends('layouts.app')
@section('content')
@php($c = $card)
@php($n = $c['first'])
@php($self = (int) $child->self_user_id === (int) auth()->id())
<div data-v2-screen="today" class="flex flex-col space-y-2.5">
    @if ($listUrl)
        <a href="{{ $listUrl }}" class="self-start min-h-[48px] px-4 rounded-full bg-surface border border-line flex items-center text-[15px] font-bold">‹ كل الأطفال</a>
    @endif
    @if ($intro)
        {{-- W4: a one-time card for existing users --}}
        <section x-data="{ show: true, walk: 0 }" x-show="show" class="bg-gold-soft text-gold-ink rounded-[22px] p-4" data-v2-intro>
            <div x-show="!walk">
                <div class="text-[18px] font-bold">شكل جديد أسهل ✨</div>
                <p class="text-[15px] mt-1 leading-7">كل حاجة بقت في ٣ أماكن تحت: «النهارده» للحفظ، «الجدول» للأيام الجاية، و«المصحف».</p>
                <div class="flex space-x-2 space-x-reverse mt-3">
                    <button type="button" class="min-h-[48px] px-5 rounded-btn bg-deep text-on-deep font-bold" x-on:click="walk = 1; setTimeout(() => walk = 2, 3300); setTimeout(() => walk = 3, 6600); setTimeout(() => { show = false; fetch(@js(route('prefs.v2')), { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, Accept: 'application/json' }, body: new URLSearchParams({ intro: 1 }) }) }, 10000)">وريني</button>
                    <button type="button" class="min-h-[48px] px-5 rounded-btn bg-surface font-bold" x-on:click="show = false; fetch(@js(route('prefs.v2')), { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, Accept: 'application/json' }, body: new URLSearchParams({ intro: 1 }) })">تمام</button>
                </div>
            </div>
            <div x-show="walk" x-cloak class="text-[16px] leading-7">
                <p x-show="walk === 1">١. <b>النهارده</b>: دوس «ابدأ» — اسمع، احفظ، وسمّع. بس كده.</p>
                <p x-show="walk === 2">٢. <b>الجدول</b>: كل يوم هيحفظ إيه — دوس على أي يوم وغيّره.</p>
                <p x-show="walk === 3">٣. <b>المصحف</b>: اقرا واسمع أي سورة. وباقي الحاجات في زرار <b>حسابي</b> فوق.</p>
            </div>
        </section>
    @endif

    @if ($c['state'] === 'plan')
        <section class="bg-deep text-on-deep rounded-[28px] px-5 py-4 flex flex-col">
            <span class="text-[16px] text-head-sub font-bold">لسه مفيش خطة</span>
            <span class="text-[26px] font-bold leading-snug">نعمل خطة {{ $self ? 'ليك' : 'لـ'.$n }}؟</span>
            <span class="text-[16px] text-head-sub mt-1">٣ أسئلة بس: هيحفظ إيه، كام آية في اليوم، وأنهي أيام.</span>
            <a href="{{ route('app.plan.setup', $child) }}" data-primary class="mt-3 h-[68px] rounded-[22px] bg-gold text-on-gold text-[24px] font-bold flex items-center justify-center">يلا نعملها</a>
        </section>
    @elseif ($c['state'] === 'new')
        <section class="bg-deep text-on-deep rounded-[28px] px-5 py-4 flex flex-col" data-hero>
            <span class="text-[16px] text-head-sub font-bold">{{ $self ? 'حفظك النهارده' : 'حفظ '.$n.' النهارده' }}</span>
            <span class="text-[28px] font-bold leading-snug">سورة {{ $c['new']['name'] }}</span>
            <span class="text-[19px] font-bold text-banner-gold">{{ \App\Services\Plan\TodayCard::range($c['new']) }}</span>
            <a href="{{ route('app.session', $child) }}" data-primary class="mt-2.5 h-[68px] rounded-[22px] bg-gold text-on-gold text-[26px] font-bold flex items-center justify-center">
                <svg width="30" height="30" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" class="ml-3"><path d="M8 5v14l11-7z"/></svg>ابدأ</a>
            <div class="mt-2.5 flex items-center justify-center space-x-2 space-x-reverse text-[15px] text-head-sub font-bold" aria-label="الخطوات: اسمع ثم احفظ ثم سمّع">
                <span>١. اسمع</span><span class="opacity-50">←</span><span>٢. احفظ</span><span class="opacity-50">←</span><span>٣. سمّع</span>
            </div>
        </section>
    @elseif ($c['state'] === 'review')
        <section class="bg-deep text-on-deep rounded-[28px] px-5 py-4 flex flex-col" data-hero>
            <span class="text-[16px] text-head-sub font-bold">{{ $c['new_done'] ? 'الحفظ خلص ✓ — فاضل المراجعة' : ($self ? 'مراجعتك النهارده' : 'مراجعة '.$n.' النهارده') }}</span>
            <span class="text-[28px] font-bold leading-snug">سورة {{ $c['review']['name'] }}</span>
            <span class="text-[19px] font-bold text-banner-gold">{{ \App\Services\Plan\TodayCard::range($c['review']) }}</span>
            <a href="{{ route('app.session', [$child, 'kind' => 'review']) }}" data-primary class="mt-2.5 h-[68px] rounded-[22px] bg-gold text-on-gold text-[26px] font-bold flex items-center justify-center">
                <svg width="30" height="30" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" class="ml-3"><path d="M8 5v14l11-7z"/></svg>ابدأ</a>
            <div class="mt-2.5 flex items-center justify-center space-x-2 space-x-reverse text-[15px] text-head-sub font-bold"><span>١. اسمع</span><span class="opacity-50">←</span><span>٢. سمّع</span></div>
        </section>
    @elseif ($c['state'] === 'off')
        <section class="bg-surface rounded-[28px] px-5 py-6 flex flex-col items-center text-center" data-hero>
            <span class="text-[40px]" aria-hidden="true">🌙</span>
            <span class="text-[24px] font-bold">النهارده إجازة</span>
            @if ($c['tomorrow'])<span class="text-[17px] text-muted mt-1">بكرة إن شاء الله: {{ $c['tomorrow'] }}</span>@endif
        </section>
    @else
        <section class="bg-mint rounded-[28px] px-5 py-6 flex flex-col items-center text-center" data-hero data-done>
            <span class="w-14 h-14 rounded-full bg-green text-white flex items-center justify-center"><svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg></span>
            <span class="text-[24px] font-bold text-deep mt-2">{{ $c['pending'] ? 'مستني تأكيدك ✓' : 'خلّص النهارده ✓' }}</span>
            @if ($c['tomorrow'])<span class="text-[17px] text-accent mt-1">بكرة: {{ $c['tomorrow'] }}</span>@endif
            @if ($c['pending'])<a href="{{ route('app.plan', $child) }}" class="mt-3 min-h-[48px] px-5 rounded-btn bg-deep text-on-deep font-bold flex items-center">أكّد</a>@endif
        </section>
    @endif

    @if ($c['state'] === 'new' && $c['review'])
        <section class="bg-surface rounded-[24px] px-4 py-3 flex items-center space-x-3 space-x-reverse">
            <div class="flex-1 min-w-0">
                <div class="text-[15px] text-muted font-bold">وبعدها مراجعة</div>
                <div class="text-[20px] font-bold truncate">سورة {{ $c['review']['name'] }}</div>
                <div class="text-[15px] text-muted">{{ \App\Services\Plan\TodayCard::range($c['review']) }}</div>
            </div>
            <a href="{{ route('app.session', [$child, 'kind' => 'review']) }}" class="h-14 px-6 rounded-[18px] border-2 border-accent text-accent text-[19px] font-bold flex items-center">راجع</a>
        </section>
    @endif

    @if ($c['yesterday'])
        <section class="bg-mint rounded-[20px] px-4 py-3 flex items-center space-x-3 space-x-reverse">
            <span class="w-10 h-10 rounded-full bg-green text-white flex items-center justify-center flex-shrink-0"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg></span>
            <span class="text-[16px] font-bold text-deep">إمبارح: {{ $c['yesterday'] }}</span>
        </section>
    @endif

    @if (in_array($c['state'], ['new', 'review'], true))
        <button type="button" x-data x-on:click="$dispatch('khota-v2-help', 'today')" class="flex items-center space-x-3 space-x-reverse px-1 pt-1 text-muted text-right min-h-[48px]">
            <span class="text-deep flex-shrink-0"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M9.5 9a2.5 2.5 0 1 1 3.5 2.3c-.7.4-1 1-1 1.7M12 17h.01"/></svg></span>
            <span class="text-[15px] leading-relaxed">مش عارف تبدأ منين؟ دوس <b class="text-ink">«ابدأ»</b> وهنمشي معاك خطوة بخطوة.</span>
        </button>
    @endif
</div>
@include('v2.partials.help')
@endsection
