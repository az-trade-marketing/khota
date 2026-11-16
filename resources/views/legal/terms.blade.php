@extends('layouts.guest')
@section('title', 'شروط الاستخدام')
@section('wide', '1')
@section('content')
{{-- UPDATE-08 W8 — DRAFT for Nasser / a lawyer to review before the stores --}}
<x-legal page="terms" :version="$version">
    <h1 class="text-xl font-bold">شروط الاستخدام</h1>
    <p>باستخدامك «خُطى» (khota.app والتطبيق) إنت موافق على الشروط دي و<a class="underline" href="{{ route('privacy') }}">سياسة الخصوصية</a>.</p>
    <ol class="list-decimal pr-5 space-y-2">
        <li><b>الخدمة:</b> أداة لتنظيم ومتابعة حفظ القرآن الكريم ومراجعته. التقييم والدرجات والخطة مساعدة للمحفظ وولي الأمر، والقرار النهائي ليهم.</li>
        <li><b>نص المصحف:</b> بيتعرض من نص مشروع تنزيل كما هو بدون أي تعديل، والتلاوات من مصادرها المذكورة في <a class="underline" href="{{ route('rights') }}">الحقوق والمصادر</a>. لو لاحظت أي خطأ في العرض بلّغنا فورًا من «اقتراح / شكوى».</li>
        <li><b>الحساب:</b> البيانات اللي بتكتبها لازم تكون صحيحة، وإنت مسؤول عن كلمة السر وعن أي حد بتديله دخول. الحساب الواحد لشخص واحد.</li>
        <li><b>الأطفال:</b> ولي الأمر (أو المحفظ / الدار بموافقة ولي الأمر) هو اللي بيضيف الطفل ويفتح له حساب، ومسؤول عن استخدامه. لازم موافقة ولي الأمر قبل تسجيل صوت الطفل.</li>
        <li><b>المجموعات (دار / مسجد / محفظ):</b> مسؤول المجموعة مسؤول عن الأعضاء اللي بيضيفهم وعن بيانات الأطفال اللي بيتابعهم، وعن الرد على طلبات أولياء الأمور (نسخة أو مسح).</li>
        <li><b>الاستخدام المقبول:</b> ممنوع أي محتوى مسيء، أو محاولة دخول حسابات أو بيانات غيرك، أو تعطيل الخدمة، أو نسخ البرنامج أو بياناته بشكل آلي.</li>
        <li><b>الملاحظات اللي بتكتبها</b> (علّم ولوّن، ملاحظات المحفظ، الرسايل) مسؤوليتك، ومتعتبرش تفسير ولا فتوى من «خُطى».</li>
        <li><b>المقابل:</b> الخدمة مجانية دلوقتي. لو حصل أي تغيير هنعلن عنه قبلها بوقت كافي.</li>
        <li><b>التوفر:</b> بنعمل أقصى جهدنا إن الخدمة تكون شغالة ومحمية، وفيه نسخ احتياطية يومية، بس مش بنضمن إنها مش هتقف أبدًا.</li>
        <li><b>إيقاف أو حذف الحساب:</b> تقدر <a class="underline" href="{{ route('legal.delete') }}">تحذف حسابك</a> في أي وقت. وإحنا ممكن نوقف حساب بيخالف الشروط دي، بعد ما نعرّف صاحبه بالسبب.</li>
        <li><b>التعديلات:</b> ممكن نحدّث الشروط، والتاريخ تحت بيوضح آخر نسخة. استمرارك في الاستخدام بعد التحديث يعني موافقتك.</li>
        <li><b>التواصل:</b> <a class="underline" href="{{ route('contact') }}">تواصل معنا</a>.</li>
    </ol>
    <x-slot:en>
        <h2 class="font-bold text-base">Terms of use</h2>
        <p>By using Khota (khota.app and the app) you accept these terms and the privacy policy. Khota is a tool to organise and follow Quran memorisation and review; scores and plans assist teachers and guardians, who make the final decisions. The Quran text is the Tanzil text, unmodified; recitations come from the sources listed on the rights page — please report any display error. Keep your account details correct and your password private; one account per person. Guardians (or a teacher / Dar with the guardian's consent) add a child and are responsible for the child's use; voice recording needs the guardian's consent. Group managers are responsible for the members they add and for answering guardians' export / deletion requests. No abusive content, no access to others' accounts or data, no disruption or automated copying. Notes you write are yours and are not tafsir or fatwa from Khota. The service is free for now; any change will be announced in advance. We work to keep it available and backed up daily but cannot guarantee uninterrupted service. You may delete your account at any time; we may suspend an account that breaks these terms after telling its owner why. We may update these terms; the date below shows the current version.</p>
    </x-slot:en>
</x-legal>
@endsection
