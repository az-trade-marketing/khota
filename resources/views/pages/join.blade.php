@extends('layouts.guest')
@section('title', 'انضم لمجموعة')
@section('content')
<div class="bg-surface rounded-card p-5 border border-line space-y-3 text-center">
    <div class="text-3xl" aria-hidden="true">{{ \App\Models\Group::WORDS[$g->type]['icon'] ?? '' }}</div>
    <h1 class="text-xl font-bold">انضم لـ«{{ $g->name }}»</h1>
    @if ($self)
        <p class="text-sm text-muted leading-6">حفظك كله (الخريطة والتسميع والرصيد السابق والطاعات) هيفضل معاك ويظهر للمسؤولين عنك في المجموعة دي. تقدر تخرج منها في أي وقت من «حسابي».</p>
        <form method="POST" action="{{ route('join.accept', request()->route('token')) }}">@csrf
            <button class="w-full min-h-[52px] rounded-btn bg-deep text-on-deep font-bold">انضم</button></form>
    @else
        <p class="text-sm text-muted leading-6">اللينك ده للي عامل «ابدأ لوحدك». لو إنت ولي أمر أو محفظ، المسؤول يضيفك برقم موبايلك.</p>
    @endif
    <a href="{{ route('home') }}" class="block text-sm font-bold text-accent min-h-[44px] leading-[44px]">رجوع</a>
</div>
@endsection
