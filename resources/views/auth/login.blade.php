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
    <p class="text-xs text-muted leading-6">نسيت كلمة السر؟ كلم إدارة الدار أو المحفظ، هيبعتلك لينك جديد على واتساب.</p>
</form>
<div class="text-center mt-4">
    <a href="{{ route('public.mushaf') }}" class="flex items-center justify-center min-h-[48px] rounded-btn border-[1.5px] border-accent text-accent font-bold mb-3">افتح المصحف من غير تسجيل</a>
    <a href="{{ route('kid.login') }}" class="text-sm text-green font-bold">دخول الطفل بالرمز</a>
    <a href="{{ route('signup.show') }}" class="block text-sm text-green font-bold mt-3">ابدأ لوحدك: احفظ وتابع نفسك (مجاني)</a>
    <a href="{{ route('group-request.show') }}" class="block text-sm text-accent font-bold mt-3">مش عندك حساب؟ اطلب مجموعة لعيلتك أو مسجدك أو دارك (مجاني)</a>
</div>
@endsection
