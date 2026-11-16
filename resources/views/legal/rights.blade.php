@extends('layouts.guest')
@section('title', 'الحقوق والمصادر')
@section('wide', '1')
@section('content')
<x-legal page="rights" :version="$version">
    <h1 class="text-xl font-bold">الحقوق والمصادر</h1>
    <ul class="list-disc pr-5 space-y-1">
        <li><b>نص المصحف:</b> مشروع تنزيل — Tanzil Quran Text (Uthmani) © tanzil.net، ترخيص CC BY 3.0 — منقول كما هو بدون أي تعديل. tanzil.net</li>
        @php($reciters = \Illuminate\Support\Facades\Schema::hasTable('reciters') ? \App\Models\Reciter::where('active', true)->orderBy('sort')->pluck('name_ar') : collect())
        <li><b>التلاوات:</b> EveryAyah.com{{ $reciters->isNotEmpty() ? ' — '.$reciters->implode('، ') : '' }}. متخزنة على سيرفر «خُطى» عشان تشتغل بسرعة ومن غير نت.</li>
        <li><b>توقيت الكلمات مع الصوت:</b> quran-align (Collin Fair) — CC BY 4.0.</li>
        <li><b>خط الآيات:</b> Digital Khatt V2 (SIL Open Font License 1.1)، وبديله Amiri Quran (SIL OFL 1.1).</li>
        <li><b>خطوط مجمع الملك فهد لطباعة المصحف الشريف</b> (إطار السورة، البسملة، علامات الجزء والحزب): مستخدمة كما هي بدون تعديل وفق ترخيصها، والبرنامج مجاني.</li>
        <li><b>خط الواجهة:</b> Cairo (SIL OFL 1.1). <b>خط عنوان الشهادة:</b> Aref Ruqaa (SIL OFL 1.1).</li>
        <li><b>البرنامج:</b> © AZ For Trade &amp; Marketing — تصميم وتنفيذ (az-eg.net). مبني بـ Laravel وLivewire وAlpine.js وTailwind CSS (MIT) وmPDF (GPL) ومكتبات مفتوحة المصدر تانية.</li>
    </ul>
    <p>نصوص التراخيص كاملة في <a class="underline" href="{{ route('about') }}#rights">عن البرنامج ← الحقوق</a>. لو إنت صاحب حق في أي حاجة هنا وعندك ملاحظة، <a class="underline" href="{{ route('contact') }}">كلمنا</a>.</p>
    <x-slot:en>
        <h2 class="font-bold text-base">Rights and sources</h2>
        <p>Quran text: Tanzil Quran Text (Uthmani), tanzil.net, CC BY 3.0 — copied verbatim. Recitations: EveryAyah.com (self-hosted). Word timings: quran-align by Collin Fair, CC BY 4.0. Quran fonts: Digital Khatt V2 and Amiri Quran (SIL OFL 1.1); King Fahd Glorious Quran Printing Complex fonts used unmodified under their licence in a free app. UI font Cairo, certificate title Aref Ruqaa (SIL OFL 1.1). Software © AZ For Trade &amp; Marketing, built with Laravel, Livewire, Alpine.js, Tailwind CSS (MIT), mPDF (GPL) and other open-source libraries. Full licence texts: About → Rights.</p>
    </x-slot:en>
</x-legal>
@endsection
