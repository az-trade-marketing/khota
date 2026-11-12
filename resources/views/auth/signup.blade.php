@extends('layouts.guest')
@section('title', 'ابدأ لوحدك')
@section('content')
<form method="POST" action="{{ route('signup.store') }}" class="bg-surface rounded-card p-5 border border-line space-y-3">
    @csrf
    <h1 class="text-xl font-bold">ابدأ لوحدك</h1>
    <p class="text-sm text-muted leading-6">احفظ وتابع نفسك: خطة كل يوم، مراجعة، وسمّع لنفسك. مجاني. (السن ١٦ سنة أو أكتر — الأصغر بيضيفه ولي أمره.)</p>
    @foreach ([['name', 'الاسم', 'text', 'name', ''], ['mobile', 'رقم الموبايل (هتدخل بيه)', 'tel', 'tel', 'ltr'], ['email', 'الإيميل (اختياري)', 'email', 'email', 'ltr'], ['age', 'السن', 'text', 'off', 'ltr']] as [$n, $l, $t, $ac, $dir])
        <div>
            <label for="su-{{ $n }}" class="block text-sm font-bold mb-1">{{ $l }}</label>
            <input id="su-{{ $n }}" name="{{ $n }}" type="{{ $t }}" value="{{ old($n) }}" autocomplete="{{ $ac }}" @if ($n === 'age') inputmode="numeric" maxlength="3" @endif
                   @if ($dir) dir="ltr" style="text-align: right" @endif class="w-full min-h-[48px] rounded-btn border border-pill-line px-3 text-base focus:border-accent focus:outline-none">
            <x-field-error :name="$n" />
        </div>
    @endforeach
    <fieldset>
        <legend class="text-sm font-bold mb-1">النوع</legend>
        <div class="flex space-x-2">
            @foreach (['boy' => 'ذكر', 'girl' => 'أنثى'] as $k => $l)
                <label class="flex-1 min-h-[48px] rounded-btn border border-pill-line flex items-center justify-center font-bold"><input type="radio" name="gender" value="{{ $k }}" class="ml-2 w-5 h-5" @checked(old('gender', 'boy') === $k)>{{ $l }}</label>
            @endforeach
        </div>
    </fieldset>
    @foreach ([['password', 'كلمة السر (٨ حروف وأرقام على الأقل)'], ['password_confirmation', 'اكتبها تاني']] as [$n, $l])
        <div>
            <label for="su-{{ $n }}" class="block text-sm font-bold mb-1">{{ $l }}</label>
            <input id="su-{{ $n }}" name="{{ $n }}" type="password" autocomplete="new-password" autocapitalize="none" autocorrect="off" spellcheck="false" dir="ltr"
                   class="w-full min-h-[48px] rounded-btn border border-pill-line px-3 text-base focus:border-accent focus:outline-none">
            <x-field-error :name="$n" />
        </div>
    @endforeach
    <div aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden"><label for="su-website">موقعك</label><input id="su-website" name="website" tabindex="-1" autocomplete="off"></div>
    <label class="flex items-start text-sm leading-6 min-h-[48px]"><input type="checkbox" name="agree" value="1" class="w-5 h-5 mt-0.5 ml-2 flex-shrink-0">
        <span>قريت <a href="{{ route('privacy') }}" target="_blank" class="text-accent font-bold underline">سياسة الخصوصية</a> — بياناتي بشوفها أنا بس، وأقدر أنزّلها أو أمسح حسابي في أي وقت.</span></label>
    <x-field-error name="agree" />
    <button type="submit" class="w-full min-h-[52px] rounded-btn bg-deep text-on-deep text-base font-bold">ابدأ</button>
    <a href="{{ route('login') }}" class="block text-center text-sm font-bold text-accent min-h-[44px] leading-[44px]">عندي حساب — دخول</a>
</form>
@endsection
