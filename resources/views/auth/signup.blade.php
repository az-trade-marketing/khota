@extends('layouts.guest')
@section('title', 'سجّل في خُطى')
@section('content')
{{-- UPDATE-08 W3: open sign-up for every type, no approval; contact verified by a code --}}
{{-- no JS on guest pages (light first load): every field visible, labels say when it matters --}}
<form method="POST" action="{{ route('signup.store') }}" class="bg-surface rounded-card p-5 border border-line space-y-4" novalidate>
    @csrf
    <h1 class="text-xl font-bold">سجّل في «خُطى» — مجانًا</h1>
    <fieldset>
        <legend class="text-sm font-bold mb-2">إنت مين؟</legend>
        <div class="grid grid-cols-2 gap-2" role="radiogroup">
            @foreach (\App\Services\Individual\OpenSignup::TYPES as $k => [$label, $hint])
                <label class="cursor-pointer">
                    <input type="radio" name="type" value="{{ $k }}" class="sr-only peer" @checked(old('type', $type ?? '') === $k)>
                    <span class="block min-h-[64px] rounded-[16px] border-2 px-2 py-2 text-center peer-checked:border-green peer-checked:bg-mint border-line peer-focus-visible:ring-2 peer-focus-visible:ring-accent">
                        <span class="block font-bold">{{ $label }}</span><span class="block text-[12px] text-muted leading-4">{{ $hint }}</span></span>
                </label>
            @endforeach
        </div>
        <x-field-error name="type" />
    </fieldset>
    <div class="space-y-3">
        <div><label for="su-name" class="block text-sm font-bold mb-1">اسمك</label>
            <input id="su-name" name="name" value="{{ old('name') }}" autocomplete="name" required class="w-full min-h-[48px] rounded-btn border border-pill-line px-3"><x-field-error name="name" /></div>
        <div><label for="su-group" class="block text-sm font-bold mb-1">اسم المسجد أو الدار أو العيلة <span class="font-normal text-muted">(اختياري — لو سيبته بنسميها باسمك)</span></label>
            <input id="su-group" name="group_name" value="{{ old('group_name') }}" class="w-full min-h-[48px] rounded-btn border border-pill-line px-3"><x-field-error name="group_name" /></div>
        <div><label for="su-mobile" class="block text-sm font-bold mb-1">رقم الموبايل</label>
            <input id="su-mobile" name="mobile" value="{{ old('mobile') }}" inputmode="tel" autocomplete="tel" required class="w-full min-h-[48px] rounded-btn border border-pill-line px-3" dir="ltr" style="text-align: right"><x-field-error name="mobile" /></div>
        <div><label for="su-email" class="block text-sm font-bold mb-1">الإيميل{{ $waVerify ? ' (اختياري)' : ' — هنبعتلك عليه رمز التأكيد' }}</label>
            <input id="su-email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" autocapitalize="none" @unless ($waVerify) required @endunless class="w-full min-h-[48px] rounded-btn border border-pill-line px-3" dir="ltr" style="text-align: right"><x-field-error name="email" /></div>
        <div class="text-sm font-bold -mb-2">لو بتحفظ لنفسك بس:</div>
        <div class="grid grid-cols-2 gap-2">
            <div><label for="su-age" class="block text-sm font-bold mb-1">السن</label><input id="su-age" name="age" inputmode="numeric" value="{{ old('age') }}" class="w-full min-h-[48px] rounded-btn border border-pill-line px-3"><x-field-error name="age" /></div>
            <div><span class="block text-sm font-bold mb-1">النوع</span><div class="flex">
                <label class="flex-1 min-h-[48px] rounded-btn border border-pill-line flex items-center justify-center ml-1"><input type="radio" name="gender" value="boy" class="ml-1" @checked(old('gender') === 'boy')> ذكر</label>
                <label class="flex-1 min-h-[48px] rounded-btn border border-pill-line flex items-center justify-center"><input type="radio" name="gender" value="girl" class="ml-1" @checked(old('gender') === 'girl')> أنثى</label></div><x-field-error name="gender" /></div>
        </div>
        @foreach (['password' => 'كلمة السر (٨ حروف وأرقام على الأقل)', 'password_confirmation' => 'اكتبها تاني'] as $n => $l)
            <div><label for="su-{{ $n }}" class="block text-sm font-bold mb-1">{{ $l }}</label>
                <input id="su-{{ $n }}" name="{{ $n }}" type="password" autocomplete="new-password" autocapitalize="none" required class="w-full min-h-[48px] rounded-btn border border-pill-line px-3" dir="ltr"><x-field-error :name="$n" /></div>
        @endforeach
        <div aria-hidden="true" style="position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);clip-path:inset(50%);white-space:nowrap"><label for="su-website">website</label><input id="su-website" name="website" tabindex="-1" autocomplete="off"></div>
        <label class="flex items-start text-sm leading-6 min-h-[48px]"><input type="checkbox" name="agree" value="1" class="w-5 h-5 ml-2 mt-1 shrink-0" @checked(old('agree'))>
            <span>قريت ووافقت على <a href="{{ Route::has('terms') ? route('terms') : route('privacy') }}" target="_blank" class="text-accent font-bold underline">الشروط</a> و<a href="{{ route('privacy') }}" target="_blank" class="text-accent font-bold underline">سياسة الخصوصية</a> <span class="text-muted">(نسخة <span dir="ltr">{{ config('khota.legal_version') }}</span>)</span>.</span></label>
        <x-field-error name="agree" />
        <button type="submit" class="w-full min-h-[52px] rounded-btn bg-deep text-on-deep font-bold">ابعت رمز التأكيد</button>
    </div>
    <a href="{{ route('login') }}" class="block text-center text-sm text-accent min-h-[44px] leading-[44px]">عندك حساب؟ ادخل</a>
</form>
@endsection
