@extends('pdf.layout')
@section('body')
@php($d = $e->details ?? [])
<h1>تقرير {{ $child->name }} — {{ $periodLabel }}</h1>
<div class="muted">{{ $child->subtitle() }} · الكود {{ $child->code }}</div>
<table width="100%" style="margin-top: 10pt"><tr>
  <td width="30%" class="box" style="text-align: center">
    <div style="font-size: 30pt; font-weight: bold; color: {{ $e->level_color }}">{{ ar($e->final_score) }}</div>
    <div class="muted">من ١٠٠</div>
    <div style="font-size: 14pt; font-weight: bold; color: {{ $e->level_color }}">{{ $e->level }}</div>
    <div class="muted">فئة السن {{ $e->band?->name }}</div>
  </td>
  <td width="4%"></td>
  <td class="box">
    <div>التسميع الشهر ده: <b>{{ ar($d['recitations'] ?? 0) }}</b> مرة · متوسط الدرجة <b>{{ \App\Support\Ar::num($d['avg_score'] ?? 0) }}</b> من ١٠</div>
    <div>حفظ جديد: <b>{{ \App\Support\Ar::num($d['pages'] ?? 0, 1) }}</b> صفحة (المتوقع لسنه {{ \App\Support\Ar::num($d['expected_pages'] ?? 0) }})</div>
    <div>الحضور: <b>{{ ar($d['attended'] ?? 0) }}</b> من {{ ar($d['scheduled'] ?? 0) }}</div>
    <div>الخريطة النهارده: متين {{ ar($mem['counts']['strong']) }} · يراجَع {{ ar($mem['counts']['review']) }} · بيتنسي {{ ar($mem['counts']['weak']) }} مقطع</div>
    @if ($pct !== null)<div>أعلى من <b>{{ \App\Support\Ar::pct($pct) }}</b> من أقرانه في نفس السن بالدار</div>@endif
  </td>
</tr></table>
<h2>مكونات الدرجة</h2>
@php($wsum = array_sum($e->weights ?? []))
<table class="t">
  <tr><th>المكوّن</th><th>الدرجة</th><th>الوزن</th><th width="40%"></th></tr>
  @foreach (array_filter($e->weights ?? [], fn ($x) => $x > 0) as $k => $w)
    @php($sc = (int) round($e->components[$k] ?? 0))
    <tr><td>{{ $comps[$k] ?? $k }}</td><td>{{ ar($sc) }}</td><td>{{ \App\Support\Ar::pct($wsum ? $w / $wsum * 100 : 0) }}</td>
      <td><table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse"><tr>
        @if ($sc > 0)<td width="{{ max(1, min(100, $sc)) }}%" style="background: #1E6B47; height: 7pt; border: 0"></td>@endif
        @if ($sc < 100)<td width="{{ 100 - max(0, min(100, $sc)) }}%" style="background: #EDEAE2; height: 7pt; border: 0"></td>@endif
      </tr></table></td></tr>
  @endforeach
</table>
@if ($goal)
  <h2>الهدف</h2>
  <div>{{ $goal->title }} — لحد {{ \App\Support\Ar::date($goal->due_date) }} · {{ \App\Services\Plan\GoalService::statusLabel($goal->forecast_status) }}</div>
@endif
@if ($e->teacher_comment)
  <h2>كلمة المحفظ</h2><div class="box">{{ $e->teacher_comment }}</div>
@endif
<h2>آخر التسميع</h2>
<table class="t"><tr><th>التاريخ</th><th>السورة</th><th>النوع</th><th>الدرجة</th></tr>
  @foreach ($recent as $r)
    <tr><td>{{ \App\Support\Ar::date($r->recorded_at) }}</td><td>{{ $quran->name($r->surah_no) }} {{ ar($r->ayah_from) }}–{{ ar($r->ayah_to) }}</td>
      <td>{{ \App\Models\Recitation::KINDS[$r->kind] ?? '' }}</td><td>{{ \App\Support\Ar::num($r->final_score) }} {{ $r->grade }}@if ($r->isAdjusted()) <span class="muted">(معدّل · آلي {{ \App\Support\Ar::num($r->auto_score) }})</span>@endif</td></tr>
  @endforeach
</table>
@endsection
