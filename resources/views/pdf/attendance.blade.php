@extends('pdf.layout')
@section('body')
<h1>كشف حضور {{ $halaqa->name }} — {{ $periodLabel }}</h1>
<div class="muted">المحفظ: {{ $halaqa->teacher?->name }} · ح = حاضر، ت = متأخر، غ = غايب، ع = بعذر</div>
<table class="t" style="margin-top: 8pt; font-size: 8pt">
  <tr><th>الطفل</th>@foreach ($days as $d)<th style="text-align: center">{{ ar($d->day) }}</th>@endforeach<th>حضور</th></tr>
  @foreach ($children as $c)
    @php($n = 0)
    <tr><td style="white-space: nowrap">{{ $c->name }}</td>
      @foreach ($days as $d)
        @php($s = $marks[$c->id][$d->toDateString()] ?? null)
        @php($n += in_array($s, ['present', 'late', 'excused'], true) ? 1 : 0)
        <td style="text-align: center; color: {{ $s === 'absent' ? '#B4310A' : '#13261F' }}">{{ ['present' => 'ح', 'late' => 'ت', 'absent' => 'غ', 'excused' => 'ع'][$s] ?? '' }}</td>
      @endforeach
      <td>{{ ar($n) }}</td></tr>
  @endforeach
</table>
@endsection
