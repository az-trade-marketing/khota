@extends('pdf.layout')
@section('body')
<h1>{{ $title }}</h1>
<div class="muted">دليل سريع — اطبعه وخليه جنبك</div>
<h2>الخطوات الأساسية</h2>
<ol style="list-style-type: arabic-indic">@foreach ($lines as $l)<li style="margin-bottom: 4pt">{{ $l }}</li>@endforeach</ol>
@foreach ($screens as $k)
    @php([$t, $ls] = config('help.screens.'.$k))
    <h2>{{ $t }}</h2>
    <ul>@foreach ($ls as $l)<li style="margin-bottom: 3pt">{{ $l }}</li>@endforeach</ul>
@endforeach
<div class="muted" style="margin-top: 10pt">اللينك: {{ config('app.url') }} · محتاج مساعدة؟ كلم إدارة الدار {{ \App\Support\Ar::digits($settings->get('dar_phone')) }}</div>
@endsection
