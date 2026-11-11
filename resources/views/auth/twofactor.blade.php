@extends('layouts.guest')
@section('title', 'التحقق بخطوتين')
@section('content')
<form method="POST" action="{{ route('twofactor.verify') }}" class="bg-surface rounded-card p-5 border border-line space-y-4">@csrf
    <h1 class="text-xl font-bold">التحقق بخطوتين</h1>
    @if ($setup)
        <p class="text-sm text-muted leading-6">امسح الكود ده بتطبيق Google Authenticator أو أي تطبيق مشابه، أو اكتب المفتاح، وبعدين اكتب الـ٦ أرقام.</p>
        <div class="flex justify-center">{!! $qr !!}</div>
        <div class="text-xs text-center" dir="ltr">{{ trim(chunk_split($secret, 4, ' ')) }}</div>
    @else
        <p class="text-sm text-muted">اكتب الـ٦ أرقام اللي في تطبيق التحقق.</p>
    @endif
    <input name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="10" dir="ltr" class="w-full min-h-[52px] rounded-btn border border-pill-line px-3 text-2xl text-center tracking-[0.4em]" aria-label="الكود">
    <x-field-error name="code" />
    <button class="w-full min-h-[48px] rounded-btn bg-deep text-on-deep font-bold">تأكيد</button>
</form>
@endsection
