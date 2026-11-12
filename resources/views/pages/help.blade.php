@extends('layouts.app')
@section('content')
@php([$title, $lines] = config('help.screens.'.$screen, config('help.screens.home')))
<div class="space-y-3">
    <h1 class="text-xl font-bold">إزاي أستخدم الشاشة دي: {{ $title }}</h1>
    <div class="bg-surface rounded-card p-4 space-y-3">
        @if (is_file(public_path("img/help/$screen.webp")))
            {{-- UPDATE-06 W5: with «توفير البيانات» the picture loads on tap --}}
            <div x-data="{ show: !(window.khotaDataSaver && window.khotaDataSaver()) }" class="text-center">
                <template x-if="show"><img src="{{ asset("img/help/$screen.webp") }}" alt="صورة مصغّرة للشاشة" width="180" height="280" loading="lazy" class="mx-auto w-[150px] h-auto rounded-tile border border-line"></template>
                <button type="button" x-show="!show" x-cloak class="min-h-[44px] px-3 rounded-btn border border-pill-line text-sm" x-on:click="show = true">اعرض صورة الشاشة (توفير البيانات شغال)</button>
                <noscript><img src="{{ asset("img/help/$screen.webp") }}" alt="صورة مصغّرة للشاشة" width="180" height="280" class="mx-auto w-[150px] h-auto"></noscript>
            </div>
        @endif
        <ol class="[list-style-type:arabic-indic] pr-5 space-y-2 text-base leading-7">@foreach ($lines as $l)<li>{{ $l }}</li>@endforeach</ol>
    </div>
    <div class="flex flex-wrap -m-1 text-sm">
        @foreach (config('help.screens') as $k => [$t])<a href="{{ route('help', ['screen' => $k]) }}" class="m-1 min-h-[48px] px-4 flex items-center rounded-full border border-pill-line bg-surface {{ $k === $screen ? 'font-bold' : '' }}">{{ $t }}</a>@endforeach
    </div>
    <div class="text-sm">
        @foreach (array_filter(['admin' => auth()->user()->isAdmin(), 'teacher' => auth()->user()->hasRole('teacher'), 'parent' => auth()->user()->hasRole('parent')]) as $role => $on)
            <a href="{{ route('guide.pdf', $role) }}" target="_blank" class="block text-green font-bold min-h-[48px]">اطبع {{ config('help.guides.'.$role)[0] }} (PDF)</a>
        @endforeach
        <a href="{{ route('privacy') }}" class="block text-muted min-h-[48px]">سياسة خصوصية بيانات الأطفال</a>
        <a href="{{ route('about') }}" class="block text-muted min-h-[48px]">عن {{ \App\Services\Brand::name() }} (المصادر والإصدار)</a>
    </div>
</div>
@endsection
