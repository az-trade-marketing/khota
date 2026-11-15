@extends('layouts.guest')
@section('title', 'رمز تغيير كلمة السر')
@section('content')
<form method="POST" action="{{ route('password.forgot.reset') }}" class="bg-surface rounded-card p-5 border border-line space-y-4" novalidate>
    @csrf
    <h1 class="text-xl font-bold">اكتب الرمز وكلمة السر الجديدة</h1>
    @if (session('nochannel'))
        <p class="text-sm bg-gold-soft text-gold-ink rounded-btn p-3 leading-6">الحساب ده مالوش إيميل نبعتله عليه رمز — كلّم مسؤول المجموعة يعملك «كلمة سر مؤقتة».</p>
    @else
        <p class="text-sm text-muted leading-6">لو الحساب موجود، بعتنا رمز من ٦ أرقام{{ session('masked') ? ' على '.session('masked') : '' }}. صالح ٥ دقايق — بص كمان في الرسايل غير المرغوب فيها.</p>
    @endif
    <div>
        <label for="code" class="block text-sm font-bold mb-1">الرمز</label>
        <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="12" required class="w-full min-h-[52px] rounded-btn border border-pill-line px-3 text-[22px] tracking-[6px] text-center" dir="ltr">
        <x-field-error name="code" />
    </div>
    <div>
        <label for="password" class="block text-sm font-bold mb-1">كلمة السر الجديدة (٨ حروف وأرقام على الأقل)</label>
        <input id="password" name="password" type="password" autocomplete="new-password" required class="w-full min-h-[48px] rounded-btn border border-pill-line px-3" dir="ltr">
        <x-field-error name="password" />
    </div>
    <div>
        <label for="password_confirmation" class="block text-sm font-bold mb-1">اكتبها تاني</label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required class="w-full min-h-[48px] rounded-btn border border-pill-line px-3" dir="ltr">
    </div>
    <button type="submit" class="w-full min-h-[48px] rounded-btn bg-deep text-on-deep font-bold">غيّر كلمة السر</button>
    <a href="{{ route('password.forgot') }}" class="block text-center text-sm text-accent min-h-[44px] leading-[44px]">اطلب رمز جديد</a>
</form>
@endsection
