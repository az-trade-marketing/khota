{{-- UPDATE-09 W1: the child account's «النهارده» — the same hero in the kid look, «ابدأ» only. No peers, no links out. --}}
@extends('layouts.kid')
@section('content')
@php($c = $card)
<div data-v2-screen="today" class="flex flex-col space-y-3">
    <h1 class="text-[26px] font-bold">أهلًا يا {{ $c['first'] }} 🌱</h1>
    @if (in_array($c['state'], ['new', 'review'], true))
        @php($it = $c['state'] === 'new' ? $c['new'] : $c['review'])
        <section class="bg-deep text-on-deep rounded-[28px] px-5 py-5 flex flex-col items-center text-center" data-hero>
            <span class="text-[17px] text-head-sub font-bold">{{ $c['state'] === 'new' ? 'حفظك النهارده' : 'مراجعتك النهارده' }}</span>
            <span class="text-[30px] font-bold leading-snug">سورة {{ $it['name'] }}</span>
            <span class="text-[19px] font-bold text-banner-gold">{{ \App\Services\Plan\TodayCard::range($it) }}</span>
            <a href="{{ route('kid.session', $c['state'] === 'review' ? ['kind' => 'review'] : []) }}" data-primary class="mt-4 w-full h-[76px] rounded-[26px] bg-gold text-on-gold text-[30px] font-bold flex items-center justify-center">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" class="ml-3"><path d="M8 5v14l11-7z"/></svg>ابدأ</a>
        </section>
    @elseif ($c['state'] === 'off')
        <section class="bg-surface rounded-[28px] px-5 py-6 text-center" data-hero><div class="text-[44px]" aria-hidden="true">🌙</div><div class="text-[24px] font-bold">النهارده إجازة</div></section>
    @elseif ($c['state'] === 'plan')
        <section class="bg-surface rounded-[28px] px-5 py-6 text-center" data-hero><div class="text-[22px] font-bold">لسه مفيش خطة</div><div class="text-[16px] text-muted mt-1">قول لبابا أو ماما يعملوها لك.</div></section>
    @else
        <section class="bg-mint rounded-[28px] px-5 py-6 text-center" data-hero data-done><div class="text-[44px]" aria-hidden="true">🌟</div><div class="text-[24px] font-bold text-deep">{{ $c['pending'] ? 'برافو! مستني بابا أو ماما يأكّدوا' : 'خلّصت النهارده ✓' }}</div>@if ($c['tomorrow'])<div class="text-[17px] text-accent mt-1">بكرة: {{ $c['tomorrow'] }}</div>@endif</section>
    @endif
</div>
@include('v2.partials.help')
@endsection
