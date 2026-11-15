@extends('layouts.guest')
@section('title', 'رمز التأكيد')
@section('content')
<form method="POST" action="{{ route('signup.verify.post') }}" class="bg-surface rounded-card p-5 border border-line space-y-4" novalidate>
    @csrf
    <h1 class="text-xl font-bold">اكتب رمز التأكيد</h1>
    <p class="text-sm text-muted leading-6">بعتنا رمز من ٦ أرقام {{ $via === 'whatsapp' ? 'على واتساب' : 'على الإيميل' }} {{ $masked }}. صالح ٥ دقايق{{ $via === 'whatsapp' ? '' : ' — بص كمان في الرسايل غير المرغوب فيها' }}.</p>
    <div><label for="code" class="block text-sm font-bold mb-1">الرمز</label>
        <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="12" required class="w-full min-h-[52px] rounded-btn border border-pill-line px-3 text-[22px] tracking-[6px] text-center" dir="ltr">
        <x-field-error name="code" /></div>
    <button type="submit" class="w-full min-h-[52px] rounded-btn bg-deep text-on-deep font-bold">تأكيد وفتح الحساب</button>
    <a href="{{ route('signup.show') }}" class="block text-center text-sm text-accent min-h-[44px] leading-[44px]">رجوع</a>
</form>
@endsection
