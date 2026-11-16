@extends('layouts.guest')
@section('title', 'تواصل معنا')
@section('wide', '1')
@section('content')
<x-legal page="contact" :version="$version">
    <h1 class="text-xl font-bold">تواصل معنا</h1>
    <ul class="list-disc pr-5 space-y-1">
        <li><b>الأسرع:</b> <a class="underline font-bold text-accent" href="{{ route('feedback.show', ['from' => '/contact']) }}">اقتراح / شكوى / مشكلة</a> — من أي صفحة، وممكن تضيف صورة، والرد بيوصلك جوه البرنامج.</li>
        <li><b>الإيميل:</b> <a class="underline" href="mailto:support@khota.app" dir="ltr">support@khota.app</a></li>
        @if ($p = $settings->get('dar_phone'))<li><b>مجموعتك:</b> كلم مسؤول المجموعة ({{ $settings->get('dar_name') }}) <span dir="ltr">{{ $p }}</span> لأي حاجة تخص بيانات طفلك فيها.</li>@endif
        <li><b>حذف الحساب:</b> <a class="underline" href="{{ route('legal.delete') }}">من هنا</a>.</li>
        <li><b>المشغّل:</b> AZ For Trade &amp; Marketing — az-eg.net</li>
    </ul>
    <x-slot:en>
        <h2 class="font-bold text-base">Contact</h2>
        <p>Fastest: the in-app «اقتراح / شكوى / مشكلة» form (photo optional; replies arrive in the app). E-mail: support@khota.app. Questions about a child's data held by a Dar or mosque: that group's manager. Account deletion: the deletion page. Operator: AZ For Trade &amp; Marketing — az-eg.net.</p>
    </x-slot:en>
</x-legal>
@endsection
