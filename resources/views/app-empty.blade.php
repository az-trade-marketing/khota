@extends('layouts.app')
@section('content')
{{-- UPDATE-04-ADD2: no learner yet → a friendly next step, never an error --}}
<div class="bg-surface rounded-card p-5 text-center space-y-3">
    <div class="text-[17px] font-bold">لسه مفيش حد تتابع حفظه</div>
    <p class="text-sm text-muted leading-6">ضيف ابنك أو بنتك، أو ابدأ تحفظ إنت كمان.</p>
    <div class="flex flex-col space-y-2">
        @if (\App\Policies\ChildPolicy::canAddChildren(auth()->user()) && Route::has('parent.children.new'))
            <a href="{{ route('parent.children.new') }}" class="min-h-[52px] flex items-center justify-center rounded-btn bg-deep text-on-deep font-bold">ضيف طفل</a>
        @endif
        @if (Route::has('me.start'))<a href="{{ route('me.start') }}" class="min-h-[52px] flex items-center justify-center rounded-btn border-2 border-accent text-accent font-bold">فعّل «ملفي أنا»</a>@endif
    </div>
    <p class="text-xs text-muted">لو المحفظ أو الدار هيضيفوا أطفالك، هيظهروا هنا لوحدهم.</p>
</div>
@endsection
