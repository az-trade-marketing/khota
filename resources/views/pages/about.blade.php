@extends('layouts.guest')
@section('title', 'عن '.\App\Services\Brand::name())
@section('content')
<div class="bg-surface rounded-card p-5 border border-line space-y-3 text-sm leading-7">
    <h1 class="text-xl font-bold">عن «{{ \App\Services\Brand::name() }}»</h1>
    <p>{{ \App\Services\Brand::tagline() }} · {{ $settings->get('dar_name') }}</p>
    <p><b>الإصدار:</b> <span dir="ltr">v{{ config('app.version') }}</span></p>
    <p><b>نص المصحف:</b> نص المصحف من مشروع تنزيل (<a class="underline" href="http://tanzil.net" target="_blank" rel="noopener">tanzil.net</a>) — منقول كما هو دون تعديل (Tanzil Quran Text, CC BY 3.0). الخط: Amiri Quran (SIL OFL).</p>
    @php($reciters = \Illuminate\Support\Facades\Schema::hasTable('reciters') ? \App\Models\Reciter::where('active', true)->orderBy('sort')->pluck('name_ar') : collect())
    @if ($reciters->isNotEmpty())
        <p><b>التلاوات:</b> EveryAyah.com — {{ $reciters->implode('، ') }}.</p>
        <p><b>توقيت الكلمات:</b> quran-align (Collin Fair) — CC BY 4.0.</p>
    @endif
    {{-- UPDATE-03 W6: «الحقوق» — fonts and their licences (texts shipped verbatim in resources/licenses) --}}
    <h2 class="text-lg font-bold pt-2" id="rights">الحقوق</h2>
    <p><b>خطوط المصحف:</b> خطوط مجمع الملك فهد لطباعة المصحف الشريف (عنوان السورة، إطار السورة، البسملة وعلامات الجزء والحزب) — مستخدمة كما هي بدون أي تعديل، والبرنامج مجاني.</p>
    <p><b>خط الآيات:</b> Digital Khatt V2 (SIL OFL 1.1) — وبديله Amiri Quran (SIL OFL 1.1).</p>
    <p><b>خط الواجهة:</b> Cairo (SIL OFL 1.1).</p>
    @foreach (['KFGQPC-fonts.txt' => 'ترخيص خطوط مجمع الملك فهد', 'DigitalKhatt-V2-NOTICE.txt' => 'Digital Khatt V2', 'OFL-1.1.txt' => 'SIL Open Font License 1.1', 'OFL-Cairo.txt' => 'Cairo — OFL'] as $f => $t)
        @if (is_file(resource_path('licenses/'.$f)))
            <details class="bg-surface rounded-btn border border-line p-2"><summary class="cursor-pointer font-bold text-sm min-h-[44px] flex items-center">{{ $t }}</summary>
                <pre class="text-[11px] whitespace-pre-wrap leading-5 max-h-72 overflow-y-auto" dir="ltr" style="text-align: left">{{ file_get_contents(resource_path('licenses/'.$f)) }}</pre></details>
        @endif
    @endforeach
    <p><a class="underline" href="{{ route('privacy') }}">خصوصية بيانات الأطفال</a></p>
    <h2 class="text-lg font-bold pt-2" id="whatsnew">ما الجديد</h2>
    @foreach (config('whatsnew') as $ver => $lines)
        <div class="text-muted mt-1" dir="ltr" style="text-align: right">v{{ $ver }}</div>
        <ul class="list-disc pr-5 text-sm">@foreach ($lines as $l)<li>{{ $l }}</li>@endforeach</ul>
        @if ($ver === '1.9.0')
            {{-- UPDATE-09 W7: pictures of the three tabs (loaded only on this page) --}}
            <div class="grid grid-cols-3 gap-2 mt-2">@foreach (['today' => 'النهارده', 'listen' => 'ابدأ: اسمع · احفظ · سمّع', 'schedule' => 'الجدول'] as $img => $cap)<figure class="text-center text-xs text-muted"><img src="/images/whatsnew/v190-{{ $img }}.jpg" alt="{{ $cap }}" width="240" loading="lazy" class="rounded-[12px] border border-line w-full h-auto"><figcaption class="mt-1">{{ $cap }}</figcaption></figure>@endforeach</div>
        @endif
    @endforeach
</div>
@endsection
