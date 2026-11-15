@extends('layouts.guest')
@section('title', 'دخول الطفل')
@section('content')
<form method="POST" action="{{ route('kid.login.post') }}" class="bg-surface rounded-card p-5 border border-line space-y-4">
    @csrf
    <h1 class="text-xl font-bold">أهلًا يا بطل</h1>
    <x-input label="اسم الدخول (أو الكود زي CH-0001)" name="code" ltr value="{{ old('code') }}" autocomplete="username" autocapitalize="none" />
    <x-field-error name="code" />
    <div>
        <label for="pin" class="block text-sm font-bold mb-1">الرمز (٤ أرقام)</label>
        <input id="pin" name="pin" type="password" inputmode="numeric" maxlength="4" pattern="[0-9٠-٩]{4}" autocomplete="off" dir="ltr"
               class="w-full min-h-[52px] rounded-btn border border-pill-line px-3 text-2xl tracking-[0.5em] text-center">
        <x-field-error name="pin" />
    </div>
    <button type="submit" class="w-full min-h-[48px] rounded-btn bg-green text-white font-bold">ادخل البستان</button>
    <p class="text-sm text-muted text-center leading-6">أو صوّر الكود اللي مع بابا أو ماما بكاميرا الموبايل 📷</p>
</form>
<div class="text-center mt-4"><a href="{{ route('login') }}" class="text-sm text-muted">دخول الكبار</a></div>
@endsection
