<html dir="rtl"><head><meta charset="utf-8"><style>
  body { font-family: cairo; color: #13261F; direction: rtl; text-align: center; }
  .frame { border: 4pt double #B7862B; padding: 26pt 30pt; height: 150mm; }
</style></head><body>
<div class="frame">
  @if ($logo)<img src="{{ $logo }}" height="60"><br>@endif
  <div style="font-size: 14pt; color: #55645D">{{ $settings->get('dar_name') }}</div>
  <div style="font-size: 30pt; font-weight: bold; color: #123B2E; margin-top: 14pt">{{ $title }}</div>
  <div style="font-size: 14pt; margin-top: 16pt">تشهد إدارة الدار بأن</div>
  <div style="font-size: 26pt; font-weight: bold; color: #1E6B47; margin-top: 8pt">{{ $child->name }}</div>
  <div style="font-size: 16pt; margin-top: 12pt">أتمّ حفظ <b>{{ $what }}</b></div>
  <div style="font-size: 12pt; color: #55645D; margin-top: 10pt">بتاريخ {{ \App\Support\Ar::date(now()) }}@if ($child->halaqa) · {{ $child->halaqa->name }} · {{ $child->halaqa->teacher?->name }}@endif</div>
  <table width="100%" style="margin-top: 30pt; font-size: 12pt"><tr>
    <td style="text-align: center">المحفظ<br><br>..................</td><td style="text-align: center">إدارة الدار<br><br>..................</td></tr></table>
</div>
</body></html>
