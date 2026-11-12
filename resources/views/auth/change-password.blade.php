@extends('layouts.guest')
@section('title', 'غيّر كلمة السر')
@section('content')
<form method="POST" action="{{ route('password.change.save') }}" onsubmit="var b = this.querySelector('button[type=submit]'); if (b.disabled) return false; b.disabled = true; b.textContent = 'جاري الحفظ…';" class="bg-surface rounded-card p-5 border border-line space-y-4">
    @csrf
    <h1 class="text-xl font-bold">غيّر كلمة السر</h1>
    @if (auth()->user()->must_change_password)
        <p class="text-sm bg-gold-soft text-gold-ink rounded-btn p-3">لازم تغيّر كلمة السر المؤقتة قبل ما تكمل.</p>
    @endif
    @php($fields = array_filter(['current_password' => $askCurrent ? ['كلمة السر الحالية', 'current-password'] : null, 'password' => ['كلمة السر الجديدة (٨ حروف وأرقام على الأقل)', 'new-password'], 'password_confirmation' => ['اكتب الجديدة تاني', 'new-password']]))
    @foreach ($fields as $f => [$label, $ac])
        <div>
            <label for="{{ $f }}" class="block text-sm font-bold mb-1">{{ $label }}</label>
            <div class="relative">
                <input id="{{ $f }}" name="{{ $f }}" type="password" autocomplete="{{ $ac }}" autocapitalize="none" autocorrect="off" spellcheck="false" required dir="ltr"
                       class="w-full min-h-[48px] rounded-btn border border-pill-line pl-12 pr-3 text-base focus:border-accent focus:outline-none">
                {{-- UPDATE-04 W0: show / hide --}}
                <button type="button" class="absolute left-1 top-0 bottom-0 w-12 flex items-center justify-center text-muted text-sm font-bold" aria-label="اظهر كلمة السر" aria-pressed="false"
                        onclick="var i = document.getElementById('{{ $f }}'); var on = i.type === 'password'; i.type = on ? 'text' : 'password'; this.setAttribute('aria-pressed', on ? 'true' : 'false'); this.textContent = on ? 'خبّي' : 'اظهر';">اظهر</button>
            </div>
            <x-field-error :name="$f" />
        </div>
    @endforeach
    @if (! $askCurrent)<p class="text-xs text-muted">دخلت دلوقتي بالباسورد المؤقت — اختار كلمة سرك الجديدة بس.</p>@endif
    <button type="submit" class="w-full min-h-[48px] rounded-btn bg-deep text-on-deep text-base font-bold">حفظ</button>
</form>
<form method="POST" action="{{ route('logout') }}" class="text-center mt-4">@csrf<button class="text-sm text-muted">خروج</button></form>
@endsection
