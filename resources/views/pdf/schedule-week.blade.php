@extends('pdf.layout')
@section('body')
@php($D = \App\Http\Controllers\V2Controller::DAYS)
@php($M = \App\Http\Controllers\V2Controller::MONTHS)
<h1>جدول {{ $child->name }}</h1>
<div class="muted">الأسبوع من {{ ar($start->day) }} {{ $M[$start->month] }} لـ {{ ar($start->copy()->addDays(6)->day) }} {{ $M[$start->copy()->addDays(6)->month] }} {{ ar($start->copy()->addDays(6)->year) }}</div>
@if ($finish)<p>ماشي كده هيخلّص {{ $finish['title'] }} يوم {{ $finish['date'] }}@if ($finish['pct'] !== null) — اتحفظ ٪{{ ar($finish['pct']) }}@endif</p>@endif
<table style="width: 100%; border-collapse: collapse; margin-top: 8pt">
    <tr><th style="border: 1px solid #ccc; padding: 6pt">اليوم</th><th style="border: 1px solid #ccc; padding: 6pt">الحفظ</th><th style="border: 1px solid #ccc; padding: 6pt">المراجعة</th><th style="border: 1px solid #ccc; padding: 6pt">✓</th></tr>
    @foreach ($rows as $r)
        @php($dd = \Illuminate\Support\Carbon::parse($r['date']))
        <tr>
            <td style="border: 1px solid #ccc; padding: 6pt">{{ $D[$dd->dayOfWeek] }} {{ ar($dd->day) }}</td>
            <td style="border: 1px solid #ccc; padding: 6pt">{{ $r['kind'] === 'off' ? 'إجازة' : ($r['label_new'] ?? '—') }}</td>
            <td style="border: 1px solid #ccc; padding: 6pt">{{ $r['kind'] === 'off' ? '' : ($r['label_review'] ?? '—') }}</td>
            <td style="border: 1px solid #ccc; padding: 6pt">{{ ($r['state'] ?? '') === 'done' ? '✓' : '' }}</td>
        </tr>
    @endforeach
</table>
@endsection
