@extends('layouts.app', ['title' => 'احفظ معاهم'])
@section('content')
{{-- UPDATE-04 W4 «ملفي أنا»: an adult member starts his OWN memorisation record (private by default, adult look) --}}
<div class="max-w-[560px] mx-auto bg-surface rounded-card p-5 border border-line space-y-4">
    <h1 class="text-xl font-bold">احفظ معاهم — «ملفي أنا»</h1>
    <p class="text-sm text-muted leading-7">إنت كمان تقدر تحفظ وتراجع: خريطة السور، الهدف، خطة كل يوم، المصحف و«كرّر واحفظ»، «سمّع لنفسك»، التذكير، وتقدّمك.
        <strong class="text-ink">ملفك خاص بيك</strong> — محدش في المجموعة شايفه إلا لو إنت فتحت «اعرض حفظي في المجموعة» من «حسابي».</p>
    <form method="POST" action="{{ route('me.start.save') }}" class="space-y-4" x-data="{ g: '{{ old('gender', 'boy') }}' }">@csrf
        <div><div class="text-sm font-bold mb-1">إنت</div>
            <div class="flex">
                <label class="flex-1 min-h-[48px] rounded-full border-[1.5px] flex items-center justify-center font-bold cursor-pointer" :class="g === 'boy' ? 'bg-deep border-deep text-on-deep' : 'border-pill-line'"><input type="radio" name="gender" value="boy" class="sr-only" x-model="g">راجل</label>
                <label class="flex-1 mr-2 min-h-[48px] rounded-full border-[1.5px] flex items-center justify-center font-bold cursor-pointer" :class="g === 'girl' ? 'bg-deep border-deep text-on-deep' : 'border-pill-line'"><input type="radio" name="gender" value="girl" class="sr-only" x-model="g">ست</label>
            </div></div>
        <div><label for="by" class="text-sm font-bold">سنة الميلاد (اختياري)</label>
            <input id="by" name="birth_year" inputmode="numeric" maxlength="4" value="{{ old('birth_year') }}" placeholder="مثلًا ١٩٨٨" class="mt-1 w-full min-h-[48px] rounded-btn border border-pill-line px-3" dir="ltr">
            <x-field-error name="birth_year" /></div>
        <button class="w-full min-h-[52px] rounded-btn bg-deep text-on-deep font-bold">ابدأ ملفي</button>
    </form>
</div>
@endsection
