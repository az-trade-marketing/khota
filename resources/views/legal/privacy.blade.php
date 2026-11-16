@extends('layouts.guest')
@section('title', 'سياسة الخصوصية')
@section('wide', '1')
@section('content')
{{-- UPDATE-08 W8 — DRAFT for Nasser / a lawyer to review before the stores (facts match the system as built) --}}
<x-legal page="privacy" :version="$version">
    <h1 class="text-xl font-bold">سياسة الخصوصية</h1>
    <p>«خُطى» برنامج لمتابعة حفظ القرآن الكريم للأطفال والكبار: للدور والمساجد والمحفظين والأسر. الصفحة دي بتشرح إحنا بنسجل إيه، وليه، ومين يشوفه، وبنمسحه إمتى.</p>

    <h2 class="text-lg font-bold pt-2">١. البيانات اللي بنسجلها</h2>
    <ul class="list-disc pr-5">
        <li><b>حساب الكبير:</b> الاسم، رقم الموبايل و/أو الإيميل، كلمة السر (متشفّرة — مفيش حد يقدر يقراها)، وإعداداتك (الثيم، التذكير…).</li>
        <li><b>بيانات الطفل أو المتعلم:</b> الاسم، تاريخ الميلاد أو السن، النوع، المجموعة / الحلقة، الحضور، التسميع والأخطاء والدرجات، خريطة الحفظ وقوته، الأهداف والخطة، التقييم الشهري، الأوسمة والشهادات، طاعاتي، وملاحظات المحفظ. الصورة اختيارية.</li>
        <li><b>حساب الطفل:</b> اسم دخول + رمز ٤ أرقام أو كود QR. <b>الطفل مالوش إيميل ولا رقم موبايل</b>، ومبيشوفش أي أطفال تانيين ولا مقارنة بيهم، ومفيش فيه لينكات لبرّه البرنامج.</li>
        <li><b>التسجيلات الصوتية («سمّع بصوتك» وتسجيل من البيت):</b> بتتسجل بموافقة ولي الأمر، وتتخزن بشكل خاص. التصحيح الآلي بيحصل <b>على سيرفر «خُطى» نفسه</b> ومبيتبعتش لأي جهة تانية.</li>
        <li><b>العلامات والملاحظات في المصحف</b> («علّم ولوّن»)، و<b>رسايل «اقتراح / شكوى»</b> (ومعاها الصفحة ونوع الجهاز ورقم الإصدار، والصورة لو أضفتها).</li>
        <li><b>بيانات تشغيل:</b> سجل بالتعديلات (مين عمل إيه وإمتى) للحماية، وعنوان IP في سجلات السيرفر.</li>
    </ul>

    <h2 class="text-lg font-bold pt-2">٢. بنستخدمها في إيه</h2>
    <p>عشان البرنامج يشتغل بس: خطة الحفظ والمراجعة، التسميع والتقييم، التقارير لولي الأمر، الإشعارات والتذكير، ورسايل الحساب (رموز الدخول وتغيير كلمة السر). <b>مفيش إعلانات، ومفيش بيع أو مشاركة للبيانات مع أي حد لأغراض تسويقية، ومفيش أدوات تحليل أو تتبع من أي شركة تانية</b> — حتى الخطوط والأصوات متخزنة عندنا.</p>

    <h2 class="text-lg font-bold pt-2">٣. مين يشوف البيانات</h2>
    <ul class="list-disc pr-5">
        <li>ولي الأمر يشوف أولاده المربوطين بيه بس. المحفظ يشوف أطفال مجموعته بس. مسؤول المجموعة يشوف مجموعته. لو الطفل اتنقل لمجموعة تانية، المحفظ القديم مبيشوفهوش تاني.</li>
        <li>المقارنة بالزملاء بتظهر كنسبة من غير أسماء، لولي الأمر والمحفظ والإدارة بس — والطفل نفسه مبيشوفهاش أبدًا.</li>
        <li>مشغّل المنصة (AZ) يقدر يوصل للبيانات للدعم الفني والحماية بس.</li>
    </ul>

    <h2 class="text-lg font-bold pt-2">٤. جهات بتساعدنا في التشغيل</h2>
    <ul class="list-disc pr-5">
        <li><b>الإشعارات على الموبايل:</b> بتتبعت عن طريق خدمة الإشعارات بتاعة المتصفح أو الموبايل (Google / Apple / Mozilla) — بيوصلها نص الإشعار بس.</li>
        <li><b>الإيميل:</b> من سيرفر البريد بتاع «خُطى» نفسه.</li>
        <li><b>واتساب</b> (لما يتفعّل): عن طريق Meta (WhatsApp Business) للرسايل اللي إنت طالبها بس، زي التقرير الأسبوعي أو رمز الدخول.</li>
    </ul>

    <h2 class="text-lg font-bold pt-2">٥. بنحتفظ بيها قد إيه</h2>
    <ul class="list-disc pr-5">
        <li>تسجيلات «سمّع بصوتك»: بتتمسح بعد <b>{{ \App\Support\Ar::digits($settings->get('voice_retention_days', 30)) }} يوم</b> (المجموعة تقدر تقلل المدة)، ونتيجة التصحيح بتفضل.</li>
        <li>تسجيلات البيت: بتتمسح بعد مراجعتها بـ <b>{{ \App\Support\Ar::digits($settings->get('audio_retention_days', 90)) }} يوم</b>.</li>
        <li>النسخ الاحتياطية: آخر ١٤ يوم بس.</li>
        <li>باقي البيانات طول ما الحساب أو المجموعة شغالين، ولحد ما تطلب مسحها.</li>
    </ul>

    <h2 class="text-lg font-bold pt-2">٦. حقوقك</h2>
    <p>تقدر تشوف بياناتك وتعدّلها من جوه البرنامج، وتطلب نسخة من بيانات طفلك من مسؤول المجموعة، و<a class="underline font-bold text-accent" href="{{ route('legal.delete') }}">تحذف حسابك وبياناتك</a> في أي وقت. بيانات طفل بتتابعه دار أو مسجد بتتمسح عن طريق مسؤول المجموعة دي.</p>

    <h2 class="text-lg font-bold pt-2">٧. الأطفال</h2>
    <p>حساب الطفل بيتعمل بس بواسطة ولي أمره أو المحفظ. ولي الأمر بيوافق على السياسة دي قبل ما بيانات الطفل تظهر، وبيوافق لوحده على تسجيل الصوت، ويقدر يسحب الموافقة ويقفل حساب الطفل في أي وقت.</p>
    <div class="bg-paper rounded-btn p-3">@include('pages.privacy-body')</div>

    <h2 class="text-lg font-bold pt-2">٨. الحماية</h2>
    <p>الاتصال مشفّر (HTTPS)، الملفات الخاصة (الصور والصوت) مش متاحة على النت وبتتفتح بلينكات مؤقتة، والصفحات مش متاحة لمحركات البحث، وكل تعديل على البيانات بيتسجل.</p>

    <h2 class="text-lg font-bold pt-2">٩. التغييرات والتواصل</h2>
    <p>لو غيّرنا السياسة دي هنكتب تاريخ التحديث تحت ونعرّفك جوه البرنامج. أي سؤال: <a class="underline" href="{{ route('contact') }}">تواصل معنا</a>.</p>

    <x-slot:en>
        <h2 class="font-bold text-base">Privacy policy</h2>
        <p>Khota («خُطى») helps Quran memorisation houses, mosques, teachers and families follow memorisation. We collect only what the app needs: adult accounts (name, mobile and/or e-mail, hashed password, settings); learner records (name, birth date or age, gender, group, attendance, recitations with errors and scores, memory map, goals, plans, monthly evaluations, medals, worship log, teacher notes; optional photo); child sign-in (username + 4-digit PIN or QR — children have no e-mail or phone, never see other children, and have no external links); voice recordings made with the guardian's consent (stored privately, analysed on our own server, never sent to third parties); Mushaf highlights and notes; feedback messages (with page, device and version); audit logs and server logs (IP).</p>
        <p>Use: only to run the service (plans, recitation, evaluation, reports, notifications, account messages). No ads, no sale or sharing for marketing, no third-party analytics or trackers; fonts and audio are self-hosted. Processors: browser/OS push services (notification text only), our own mail server, and Meta WhatsApp Business when enabled for messages you ask for.</p>
        <p>Access: a guardian sees only linked children; a teacher only his group; a group manager his group; peer comparison is shown as an anonymous percentage to adults only, never to the child. Retention: voice tasmee recordings {{ $settings->get('voice_retention_days', 30) }} days; home recordings {{ $settings->get('audio_retention_days', 90) }} days after review; backups 14 days; other data while the account/group is active or until you ask for deletion.</p>
        <p>Your rights: view and correct your data in the app, request an export from your group manager, and <a class="underline" href="{{ route('legal.delete') }}">delete your account and data</a> at any time. Children's accounts are created only by a guardian or teacher; guardians accept this policy before a child's data is shown and separately consent to voice recording. Security: HTTPS, private signed links for photos/audio, no search indexing, audit trail. Contact: <a class="underline" href="{{ route('contact') }}">contact page</a>.</p>
    </x-slot:en>
</x-legal>
@endsection
