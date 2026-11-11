@extends('layouts.app')
@section('content')
@php([$title, $lines] = config('help.screens.'.$screen, config('help.screens.home')))
<div class="space-y-3">
    <h1 class="text-xl font-bold">إزاي أستخدم الشاشة دي: {{ $title }}</h1>
    <div class="bg-surface rounded-card p-4"><ol class="list-decimal pr-5 space-y-2 text-[15px] leading-7">@foreach ($lines as $l)<li>{{ $l }}</li>@endforeach</ol></div>
    <div class="flex flex-wrap -m-1 text-sm">
        @foreach (config('help.screens') as $k => [$t])<a href="{{ route('help', ['screen' => $k]) }}" class="m-1 min-h-[36px] px-3 flex items-center rounded-full border border-pill-line bg-surface {{ $k === $screen ? 'font-bold' : '' }}">{{ $t }}</a>@endforeach
    </div>
    <div class="text-sm">
        @foreach (array_filter(['admin' => auth()->user()->isAdmin(), 'teacher' => auth()->user()->hasRole('teacher'), 'parent' => auth()->user()->hasRole('parent')]) as $role => $on)
            <a href="{{ route('guide.pdf', $role) }}" target="_blank" class="block text-green font-bold min-h-[36px]">اطبع {{ config('help.guides.'.$role)[0] }} (PDF)</a>
        @endforeach
        <a href="{{ route('privacy') }}" class="block text-muted min-h-[36px]">سياسة خصوصية بيانات الأطفال</a>
        <a href="{{ route('about') }}" class="block text-muted min-h-[36px]">عن {{ \App\Services\Brand::name() }} (المصادر والإصدار)</a>
    </div>
</div>
@endsection
