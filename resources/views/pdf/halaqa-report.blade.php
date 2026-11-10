@extends('pdf.layout')
@section('body')
<h1>تقرير {{ $title }} — {{ $periodLabel }}</h1>
<div class="muted">{{ $sub }}</div>
<table class="t" style="margin-top: 8pt">
  <tr><th>#</th><th>الطفل</th>@foreach ($comps as $n)<th>{{ $n }}</th>@endforeach<th>النهائي</th><th>المستوى</th></tr>
  @foreach ($rows as $i => $e)
    <tr><td>{{ ar($i + 1) }}</td><td>{{ $e->child?->name }}</td>
      @foreach ($comps as $k => $n)<td>{{ isset($e->components[$k]) ? ar((int) round($e->components[$k])) : '—' }}</td>@endforeach
      <td><b>{{ ar($e->final_score) }}</b></td><td style="color: {{ $e->level_color }}">{{ $e->level }}</td></tr>
  @endforeach
</table>
<div class="muted" style="margin-top: 6pt">متوسط الحلقة: {{ ar((int) round($rows->avg('final_score') ?? 0)) }} من ١٠٠ · عدد الأطفال {{ ar($rows->count()) }}</div>
@endsection
