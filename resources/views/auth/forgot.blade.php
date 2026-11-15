@extends('layouts.guest')
@section('title', 'نسيت كلمة السر')
@section('content')
{{-- UPDATE-08 W2: code on a configured channel (e-mail now; WhatsApp later) --}}
<form method="POST" action="{{ route('password.forgot.send') }}" class="bg-surface rounded-card p-5 border border-line space-y-4" novalidate>
    @csrf
    <h1 class="text-xl font-bold">نسيت كلمة السر</h1>
    <p class="text-sm text-muted leading-6">اكتب رقم موبايلك أو إيميلك. لو حسابك فيه إيميل{{ app(\App\Services\WhatsApp\Sender::class)->configured('otp') ? ' أو واتساب' : '' }} هيوصلك رمز من ٦ أرقام تغيّر بيه كلمة السر.</p>
    <div>
        <label for="login" class="block text-sm font-bold mb-1">رقم الموبايل أو الإيميل</label>
        <input id="login" name="login" type="text" inputmode="email" autocomplete="username" autocapitalize="none" required value="{{ old('login') }}"
               class="w-full min-h-[48px] rounded-btn border border-pill-line px-3 text-base" dir="ltr" style="text-align: right">
        <x-field-error name="login" />
    </div>
    <button type="submit" class="w-full min-h-[48px] rounded-btn bg-deep text-on-deep font-bold">ابعت الرمز</button>
    <a href="{{ route('login') }}" class="block text-center text-sm text-accent min-h-[44px] leading-[44px]">رجوع لتسجيل الدخول</a>
</form>
@endsection
