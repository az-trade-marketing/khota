@extends('layouts.guest')
@section('title', 'تسجيل الدخول')
@section('content')
<form method="POST" action="{{ route('login') }}" class="bg-surface rounded-card p-5 border border-line space-y-4" novalidate>
    @csrf
    <h1 class="text-xl font-bold">تسجيل الدخول</h1>
    <div>
        <label for="login" class="block text-sm font-bold mb-1">رقم الموبايل أو الإيميل</label>
        <input id="login" name="login" type="text" inputmode="email" autocomplete="username" autocapitalize="none" autocorrect="off" spellcheck="false" required value="{{ old('login') }}"
               class="w-full min-h-[48px] rounded-btn border border-pill-line px-3 text-base focus:border-accent focus:outline-none" dir="ltr" style="text-align: right">
        <x-field-error name="login" />
    </div>
    <div>
        <label for="password" class="block text-sm font-bold mb-1">كلمة السر</label>
        <input id="password" name="password" type="password" autocomplete="current-password" autocapitalize="none" autocorrect="off" spellcheck="false" required
               class="w-full min-h-[48px] rounded-btn border border-pill-line px-3 text-base focus:border-accent focus:outline-none" dir="ltr">
        <x-field-error name="password" />
    </div>
    <label class="flex items-center text-sm text-muted"><input type="checkbox" name="remember" value="1" checked class="ml-2 w-5 h-5"> افتكرني على الجهاز ده</label>
    <button type="submit" class="w-full min-h-[48px] rounded-btn bg-deep text-on-deep text-base font-bold">دخول</button>
    {{-- UPDATE-08 W2: self-service by code when a channel exists (e-mail now) --}}
    @if (\App\Services\Notify\Notifier::mailReady() || app(\App\Services\WhatsApp\Sender::class)->configured('otp'))
        <a href="{{ route('password.forgot') }}" class="block text-center font-bold text-accent min-h-[44px] leading-[44px]">نسيت كلمة السر؟ غيّرها برمز</a>
    @endif
    {{-- UPDATE-05 W5: no SMS — the group manager makes a temporary password from «المستخدمين» --}}
    @php($ph = preg_replace('/\D/', '', (string) app(\App\Services\Settings::class)->get('dar_phone')))
    <details class="text-sm">
        <summary class="min-h-[44px] flex items-center cursor-pointer font-bold text-accent">نسيت كلمة السر؟</summary>
        <div class="text-muted leading-7 pb-1">كلم مسؤول المجموعة بتاعتك (الدار / المسجد / الأسرة) أو المحفظ: هيعملك <b>كلمة سر مؤقتة</b> من «المستخدمين» ويبعتهالك على واتساب، وأول ما تدخل بيها هتختار كلمة سر جديدة.
            @if (strlen($ph) >= 10)<a href="https://wa.me/{{ str_starts_with($ph, '0') ? '2'.$ph : $ph }}?text={{ rawurlencode('السلام عليكم، نسيت كلمة السر بتاعتي على «خُطى» — محتاج كلمة سر مؤقتة.') }}" target="_blank" rel="noopener" class="mt-2 flex items-center justify-center min-h-[48px] rounded-btn bg-green text-white font-bold">كلّم المسؤول على واتساب</a>@endif
        </div>
    </details>
</form>
<div class="text-center mt-4">
    <a href="{{ route('public.mushaf') }}" class="flex items-center justify-center min-h-[48px] rounded-btn border-[1.5px] border-accent text-accent font-bold mb-3">افتح المصحف من غير تسجيل</a>
    <a href="{{ route('kid.login') }}" class="text-sm text-green font-bold">دخول الطفل بالرمز</a>
    <a href="{{ route('signup.show') }}" class="block text-sm text-green font-bold mt-3">ابدأ لوحدك: احفظ وتابع نفسك (مجاني)</a>
    <a href="{{ route('group-request.show') }}" class="block text-sm text-accent font-bold mt-3">مش عندك حساب؟ اطلب مجموعة لعيلتك أو مسجدك أو دارك (مجاني)</a>
</div>
@endsection
