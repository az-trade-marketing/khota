@extends('layouts.guest')
@section('title', 'حذف الحساب والبيانات')
@section('wide', '1')
@section('content')
{{-- UPDATE-08 W8 «حذف الحساب والبيانات» — public (Google Play) + in-app; works without JS --}}
<x-legal page="delete" :version="$version">
    <h1 class="text-xl font-bold">حذف الحساب والبيانات</h1>
    <p>تقدر تحذف حسابك في «خُطى» في أي وقت، من جوه البرنامج أو من الصفحة دي من غير التطبيق.</p>
    <div class="grid sm:grid-cols-2">
        <div class="m-1 bg-red-soft rounded-btn p-3"><b>بيتمسح:</b>
            <ul class="list-disc pr-5 text-[14px] leading-7">
                <li>بيانات حسابك: الاسم والموبايل والإيميل وكلمة السر والإعدادات والإشعارات وأجهزة التذكير.</li>
                <li>علاماتك وملاحظاتك الشخصية في المصحف.</li>
                <li>حفظك إنت (لو بتحفظ لنفسك)، وأي طفل إنت بس اللي متابعه (مالوش ولي أمر تاني ولا محفظ) — بكل تسميعه وتسجيلاته.</li>
                <li>مجموعتك لو كنت إنت لوحدك فيها.</li>
            </ul></div>
        <div class="m-1 bg-paper rounded-btn p-3"><b>بيفضل:</b>
            <ul class="list-disc pr-5 text-[14px] leading-7">
                <li>بيانات طفل بتتابعه دار أو مسجد أو محفظ أو ولي أمر تاني — دي تبع المجموعة، وتتمسح عن طريق مسؤولها.</li>
                <li>سجل التعديلات من غير بياناتك الشخصية (للحماية)، والإحصائيات العامة.</li>
                <li>النسخ الاحتياطية بتتمسح لوحدها خلال ١٤ يوم.</li>
            </ul></div>
    </div>
    <p class="font-bold">الحساب بيتقفل فورًا، وبيتمسح نهائي بعد {{ \App\Support\Ar::digits($grace) }} أيام (عشان لو حد طلبها غلط يلحق يكلمنا).</p>

    @if ($u && $pending)
        <div class="bg-gold-soft rounded-btn p-3 font-bold">طلب الحذف بتاعك وصل وهيتنفّذ في ميعاده.</div>
    @elseif ($u)
        <form method="POST" action="{{ route('legal.delete.mine') }}" class="bg-paper rounded-btn p-4 space-y-3">
            @csrf
            <div class="font-bold">احذف حسابي ({{ $u->name }})</div>
            <div><label for="d-pw" class="block text-sm font-bold mb-1">كلمة السر</label>
                <input id="d-pw" type="password" name="password" required autocomplete="current-password" class="w-full min-h-[48px] rounded-btn border border-pill-line px-3" dir="ltr">
                <x-field-error name="password" /></div>
            <div><label for="d-c" class="block text-sm font-bold mb-1">اكتب كلمة «احذف» عشان نتأكد</label>
                <input id="d-c" name="confirm" required autocomplete="off" class="w-full min-h-[48px] rounded-btn border border-pill-line px-3">
                <x-field-error name="confirm" /></div>
            <button class="w-full min-h-[52px] rounded-btn bg-red text-white font-bold">احذف حسابي نهائيًا</button>
        </form>
    @elseif ($step === 'code')
        <form method="POST" action="{{ route('legal.delete.confirm') }}" class="bg-paper rounded-btn p-4 space-y-3">
            @csrf
            <div><label for="d-code" class="block text-sm font-bold mb-1">الرمز اللي وصلك (٦ أرقام)</label>
                <input id="d-code" name="code" inputmode="numeric" maxlength="12" required autocomplete="one-time-code" class="w-full min-h-[52px] rounded-btn border border-pill-line px-3 text-2xl tracking-[0.4em] text-center" dir="ltr">
                <x-field-error name="code" /></div>
            <button class="w-full min-h-[52px] rounded-btn bg-red text-white font-bold">أكّد حذف الحساب</button>
        </form>
        <form method="POST" action="{{ route('legal.delete.restart') }}" class="text-center">@csrf<button class="min-h-[44px] text-sm underline text-muted">ابدأ من الأول</button></form>
    @else
        <form method="POST" action="{{ route('legal.delete.code') }}" class="bg-paper rounded-btn p-4 space-y-3">
            @csrf
            <div class="font-bold">من غير التطبيق</div>
            <div><label for="d-ct" class="block text-sm font-bold mb-1">رقم الموبايل أو الإيميل بتاع الحساب</label>
                <input id="d-ct" name="contact" required maxlength="120" class="w-full min-h-[48px] rounded-btn border border-pill-line px-3" dir="ltr" value="{{ old('contact') }}">
                <x-field-error name="contact" /></div>
            <button class="w-full min-h-[52px] rounded-btn bg-deep text-on-deep font-bold">ابعتلي رمز التأكيد</button>
            <p class="text-xs text-muted leading-6">الرمز بيوصل على إيميل الحساب. لو حسابك مالوش إيميل: <a class="underline" href="{{ route('login') }}">ادخل</a> واحذفه من جوه، أو ابعتلنا على <span dir="ltr">support@khota.app</span> من رقمك أو إيميلك.</p>
        </form>
        <p class="text-sm">عندك حساب ومعاك كلمة السر؟ <a class="underline font-bold" href="{{ route('login') }}">ادخل</a> وارجع للصفحة دي.</p>
    @endif

    <x-slot:en>
        <h2 class="font-bold text-base">Delete your account and data</h2>
        <p>You can delete your Khota account at any time — signed in (password + type «احذف»), or on this page without the app (we send a 6-digit code to the account's e-mail). The account is closed at once and permanently deleted after {{ $grace }} days. Deleted: your account data (name, mobile, e-mail, password, settings, notifications, devices), your personal Mushaf marks and notes, your own memorisation record, any child followed only by you (no other guardian, no teacher) with all recitations and recordings, and a group where you were the only member. Kept: records of children followed by a Dar, mosque, teacher or another guardian (deleted through that group's manager), the audit log without your personal data, and aggregate statistics; backups expire within 14 days. No e-mail on your account? Sign in and delete inside the app, or write to support@khota.app.</p>
    </x-slot:en>
</x-legal>
@endsection
