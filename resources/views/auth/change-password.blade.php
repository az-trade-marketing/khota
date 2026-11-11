@extends('layouts.guest')
@section('title', 'غيّر كلمة السر')
@section('content')
<form method="POST" action="{{ route('password.change.save') }}" class="bg-surface rounded-card p-5 border border-line space-y-4">
    @csrf
    <h1 class="text-xl font-bold">غيّر كلمة السر</h1>
    @if (auth()->user()->must_change_password)
        <p class="text-sm bg-gold-soft text-gold-ink rounded-btn p-3">لازم تغيّر كلمة السر المؤقتة قبل ما تكمل.</p>
    @endif
    @foreach (['current_password' => ['كلمة السر الحالية', 'current-password'], 'password' => ['كلمة السر الجديدة (٨ حروف وأرقام على الأقل)', 'new-password'], 'password_confirmation' => ['اكتب الجديدة تاني', 'new-password']] as $f => [$label, $ac])
        <div>
            <label for="{{ $f }}" class="block text-sm font-bold mb-1">{{ $label }}</label>
            <input id="{{ $f }}" name="{{ $f }}" type="password" autocomplete="{{ $ac }}" required dir="ltr"
                   class="w-full min-h-[48px] rounded-btn border border-pill-line px-3 text-base focus:border-accent focus:outline-none">
            <x-field-error :name="$f" />
        </div>
    @endforeach
    <button type="submit" class="w-full min-h-[48px] rounded-btn bg-deep text-on-deep text-base font-bold">حفظ</button>
</form>
<form method="POST" action="{{ route('logout') }}" class="text-center mt-4">@csrf<button class="text-sm text-muted">خروج</button></form>
@endsection
