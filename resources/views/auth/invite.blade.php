@extends('layouts.guest')
@section('title', 'اختار كلمة السر')
@section('content')
<form method="POST" action="{{ route('invite.accept', $token) }}" class="bg-surface rounded-card p-5 border border-line space-y-4">
    @csrf
    <h1 class="text-xl font-bold">أهلًا {{ $invite->user->name }}</h1>
    <p class="text-sm text-muted leading-6">اختار كلمة سر (٨ حروف وأرقام على الأقل). بعد كده هتدخل برقم موبايلك
        @if ($invite->user->mobile)<span dir="ltr" class="font-bold text-ink">{{ \App\Support\Ar::digits($invite->user->mobile) }}</span>@endif.</p>
    @foreach (['password' => 'كلمة السر', 'password_confirmation' => 'اكتبها تاني'] as $f => $l)
        <div>
            <label for="{{ $f }}" class="block text-sm font-bold mb-1">{{ $l }}</label>
            <input id="{{ $f }}" name="{{ $f }}" type="password" autocomplete="new-password" required dir="ltr" class="w-full min-h-[48px] rounded-btn border border-pill-line px-3">
            <x-field-error :name="$f" />
        </div>
    @endforeach
    <button class="w-full min-h-[48px] rounded-btn bg-deep text-on-deep font-bold">حفظ والدخول</button>
</form>
@endsection
