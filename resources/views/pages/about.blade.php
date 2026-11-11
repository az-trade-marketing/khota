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
    <p><b>خط الواجهة:</b> IBM Plex Sans Arabic (SIL OFL).</p>
    <p><a class="underline" href="{{ route('privacy') }}">خصوصية بيانات الأطفال</a></p>
</div>
@endsection
