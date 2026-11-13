@extends('layouts.guest')
@section('title', 'اطلب مجموعة')
@section('content')
@php(session()->put('rg_shown', time()))
<div class="bg-surface rounded-card p-5 border border-line space-y-4">
    <h1 class="text-xl font-bold">اطلب مجموعة لعيلتك أو مسجدك أو دارك</h1>
    @if ($sent)
        <div class="bg-mint text-accent rounded-btn p-3 text-sm leading-6 font-bold" role="status">وصلنا طلبك ✓ — هنراجعه ونبعتلك الرد على واتساب على الرقم اللي كتبته.</div>
        <a href="{{ route('login') }}" class="block text-center text-sm font-bold text-accent min-h-[44px] leading-[44px]">رجوع لتسجيل الدخول</a>
    @else
        <p class="text-sm text-muted leading-6">«خُطى» مجاني بالكامل لأي عدد. بعد الموافقة هيوصلك لينك تختار منه كلمة السر وتبدأ تضيف الأطفال والمحفظين.</p>
        <form method="POST" action="{{ route('group-request.store') }}" class="space-y-3">
            @csrf
            <div>
                <div class="text-sm font-bold mb-1">النوع</div>
                <div class="grid grid-cols-3 gap-2" x-data="{ t: '{{ old('type', 'family') }}' }">
                    @foreach (collect(\App\Models\Group::TYPES)->only(\App\Models\Group::GROUP_TYPES) as $k => $l)
                        <label class="min-h-[48px] rounded-btn border-[1.5px] flex items-center justify-center text-sm font-bold cursor-pointer" :class="t === '{{ $k }}' ? 'bg-deep border-deep text-on-deep' : 'border-pill-line'">
                            <input type="radio" name="type" value="{{ $k }}" x-model="t" class="sr-only">{{ \App\Models\Group::WORDS[$k]['icon'] }} {{ $l }}</label>
                    @endforeach
                </div>
            </div>
            @foreach ([['name', 'اسم المجموعة (مثلًا: عائلة فلان / مسجد …)', 'text', ''], ['area', 'المنطقة (اختياري)', 'text', ''], ['manager_name', 'اسم المسؤول', 'text', ''], ['manager_mobile', 'موبايل المسؤول (واتساب)', 'tel', 'ltr'], ['expected_children', 'عدد الأطفال المتوقع (تقريبًا)', 'text', 'ltr']] as [$n, $l, $type, $dir])
                <div>
                    <label for="rg-{{ $n }}" class="block text-sm font-bold mb-1">{{ $l }}</label>
                    <input id="rg-{{ $n }}" name="{{ $n }}" type="{{ $type }}" value="{{ old($n) }}" @if ($dir) dir="ltr" style="text-align: right" @endif
                        @if ($n === 'expected_children') inputmode="numeric" @endif autocomplete="off"
                        class="w-full min-h-[48px] rounded-btn border border-pill-line px-3 text-base focus:border-accent focus:outline-none">
                    <x-field-error :name="$n" />
                </div>
            @endforeach
            <div aria-hidden="true" style="position:absolute;left:-9999px;top:auto;width:1px;height:1px;overflow:hidden">
                <label for="rg-website">موقعك</label><input id="rg-website" name="website" type="text" tabindex="-1" autocomplete="off">
            </div>
            <button type="submit" class="w-full min-h-[48px] rounded-btn bg-deep text-on-deep text-base font-bold">ابعت الطلب</button>
        </form>
    @endif
</div>
@endsection
