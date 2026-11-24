{{-- UPDATE-09 W1/W4 «حسابي والمزيد»: everything that is not on the main path, one level down, with icons + search. Old screens
     moved here (nothing deleted). --}}
@extends('layouts.app')
@section('content')
@php($u = auth()->user())
@php($c = $child)
@php($cn = $c ? ((int) $c->self_user_id === (int) $u->id ? 'أنا' : explode(' ', trim($c->name))[0]) : null)
@php($pendingV = \App\Livewire\App\Tasmeeat::pendingCount($u))
@php($unread = $u->unreadNotifications()->count())
@php($items = array_values(array_filter([
    $c ? ['🗺️', 'خريطة السور', 'كل سورة واتحفظ منها قد إيه', route('app.map', $c)] : null,
    $c ? ['📋', 'خطة النهارده بالتفصيل', 'الحفظ والمراجعة وعلامات «خلص»', route('app.plan', $c)] : null,
    $c && $u->can('setGoal', $c) ? ['🎯', 'الخطة والهدف', 'يحفظ إيه، كام آية، وأنهي أيام', route('app.plan.setup', $c)] : null,
    ['🎙', 'التسميعات'.($pendingV ? ' · محتاج مراجعة ('.ar($pendingV).')' : ''), 'كل التسميعات والتسجيلات', $c ? route('app.tasmeeat', $c) : route('tasmeeat.inbox')],
    $c && $u->can('teach', $c) ? ['✍️', 'التسميع المفصّل', 'أنواع الأخطاء والدرجة بالأرقام', route('app.tasmee', $c)] : null,
    $c ? ['📊', 'التقييم الشهري', 'مستوى الشهر والمقارنة', route('app.eval', $c)] : null,
    $c ? ['📄', 'التقارير الأسبوعية', 'تقرير كل أسبوع وإرساله', route('app.reports', $c)] : null,
    $c && Route::has('app.medals') ? ['🏅', 'الأوسمة والشهادات', 'اللي كسبه والشهادات', route('app.medals', $c)] : null,
    $c && $u->can('viewDeeds', $c) ? ['🌙', 'طاعاتي', 'الصلاة والأذكار', route('app.deeds', $c)] : null,
    $c && $u->can('teach', $c) ? ['✂️', 'قسّم السورة', 'لو عايز تقسيم غير اللي اتعمل لوحده', route('app.split.today', $c)] : null,
    $c && \App\Services\Kid\KidAccount::canManage($u, $c) ? ['👧', 'حساب لـ'.$cn, 'يدخل لوحده على موبايله', route('app.kid-account', $c)] : null,
    $c && \App\Policies\ChildPolicy::guardianLink($u, $c) ? ['🏠', 'سجّل تسميع من البيت', 'ابعت تسجيل للمحفظ', route('app.record', $c)] : null,
    ['🔔', 'التذكير', 'إشعار في ميعاد الحفظ', route('reminders')],
    ['✉️', 'التنبيهات'.($unread ? ' ('.ar($unread).')' : ''), 'الرسايل اللي وصلتك', route('notifications')],
    $u->hasRole('parent') && Route::has('parent.home') ? ['👨‍👩‍👧', 'أولادي', 'كل أطفالك وإضافة طفل', route('parent.home')] : null,
    $u->hasRole('teacher') ? ['🎧', 'تسجيلات البيت', 'تسجيلات مستنية تسمعها', route('app.recordings')] : null,
    $u->hasAnyRole(['owner', 'admin', 'supervisor']) ? ['🏫', 'لوحة الإدارة', 'المجموعات والناس والإعدادات', route('admin.dashboard')] : null,
    $self ? ['👤', 'حسابي', 'ملفي وبياناتي', route('me')] : (Route::has('me.start') ? ['👤', 'احفظ معاهم — ملفي أنا', 'ملف حفظ خاص بيك', route('me.start')] : null),
    ['❓', 'المساعدة', 'إزاي أستخدم البرنامج', route('help')],
    ['📩', 'اقتراح / شكوى / مشكلة', 'ابعتلنا', route('feedback.show', ['from' => '/more'])],
    ['🔑', 'كلمة السر', 'غيّر كلمة السر', route('password.change')],
    ['📜', 'الخصوصية والشروط', '', route('privacy')],
])))
<div data-v2-screen="more" class="flex flex-col space-y-3" x-data="{ q: '' }">
    <h1 class="text-[24px] font-bold">حسابي والمزيد</h1>
    <input type="search" x-model="q" placeholder="دوّر…" aria-label="دوّر في القائمة" class="h-[52px] rounded-[18px] border border-line bg-surface px-4 text-[17px]">
    @if (($c && $u->can('teach', $c)) || $u->hasAnyRole(['teacher', 'admin', 'owner', 'supervisor']))
        {{-- W2 «وضع المحفظ»: the detailed tasmee (error types, numeric score, adjustment) inside the session --}}
        <form method="POST" action="{{ route('prefs.v2') }}" class="bg-surface rounded-[20px] px-4 py-3 flex items-center space-x-3 space-x-reverse" x-show="!q">
            @csrf<input type="hidden" name="teacher_mode" value="{{ $teacherMode ? 0 : 1 }}">
            <div class="flex-1"><div class="text-[17px] font-bold">وضع المحفظ</div><div class="text-[14px] text-muted">أنواع الأخطاء والدرجة بالأرقام جوّه التسميع</div></div>
            <button data-teacher-mode role="switch" aria-checked="{{ $teacherMode ? 'true' : 'false' }}" class="w-16 h-9 rounded-full relative {{ $teacherMode ? 'bg-green' : 'bg-line' }}"><span class="absolute top-1 w-7 h-7 rounded-full bg-white {{ $teacherMode ? 'left-1' : 'right-1' }}"></span><span class="sr-only">{{ $teacherMode ? 'شغال' : 'مقفول' }}</span></button>
        </form>
    @endif
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
        @foreach ($items as [$icon, $label, $sub, $href])
            <a href="{{ $href }}" data-more-item x-show="!q || khotaNorm(@js($label.' '.$sub)).includes(khotaNorm(q))" class="bg-surface rounded-[20px] min-h-[64px] px-4 py-2 flex items-center space-x-3 space-x-reverse">
                <span class="w-11 h-11 rounded-[14px] bg-paper flex items-center justify-center text-[22px] flex-shrink-0" aria-hidden="true">{{ $icon }}</span>
                <span class="flex-1 min-w-0"><span class="block text-[17px] font-bold truncate">{{ $label }}</span>@if ($sub)<span class="block text-[14px] text-muted truncate">{{ $sub }}</span>@endif</span>
            </a>
        @endforeach
    </div>
    <div class="bg-surface rounded-[20px] p-3 flex flex-col space-y-2" x-show="!q">
        <x-data-saver />
        <button type="button" data-install hidden class="min-h-[48px] px-3 rounded-btn bg-mint text-accent font-bold" onclick="window.khotaDoInstall()">ثبّت التطبيق على الموبايل</button>
        <form method="POST" action="{{ route('prefs.lite') }}">@csrf<button class="w-full min-h-[48px] px-3 rounded-btn bg-paper text-right" x-data x-text="'وضع خفيف: ' + (document.documentElement.dataset.lite === '1' ? 'شغال' : 'مقفول')">وضع خفيف</button></form>
    </div>
    <div class="flex space-x-2 space-x-reverse" x-show="!q">
        <a href="{{ route('legal.delete') }}" class="flex-1 min-h-[48px] rounded-btn bg-surface text-red flex items-center justify-center">حذف الحساب</a>
        <form method="POST" action="{{ route('logout') }}" class="flex-1">@csrf<button class="w-full min-h-[48px] rounded-btn bg-surface text-red font-bold">خروج</button></form>
    </div>
</div>
@endsection
