@php
    // UPDATE-07 W5 «برافو يا بطل!» — board CertKids.dc.html, A4 landscape (viewBox 1123×794 px)
    $foot = fn ($x, $y, $fill, $rot) => '<g transform="translate('.$x.','.$y.') rotate('.$rot.')" fill="'.$fill.'"><ellipse cx="0" cy="0" rx="12" ry="18"/><circle cx="-7" cy="-24" r="4"/><circle cx="0" cy="-27" r="4.3"/><circle cx="7" cy="-24" r="4"/></g>';
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="1123" height="794" viewBox="0 0 1123 794">'
        .'<defs><linearGradient id="g" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#1E6B47"/><stop offset="1" stop-color="#2E8B57"/></linearGradient></defs>'
        .'<rect width="1123" height="794" fill="url(#g)"/>'
        .'<path d="M0 640 C 260 560 560 600 820 640 C 960 660 1060 640 1123 620 V794 H0 Z" fill="#A8D88A"/>'
        .'<path d="M0 690 C 300 640 700 700 1123 660 V794 H0 Z" fill="#86C06C"/>'
        .'<rect x="40" y="36" width="1043" height="672" rx="40" fill="#FFFCF3" stroke="#F2C744" stroke-width="7"/>'
        .'<rect x="56" y="52" width="1011" height="640" rx="30" fill="none" stroke="#EADFB8" stroke-width="2" stroke-dasharray="10 8"/>'
        .$foot(150, 698, '#2E7D4F', -12).$foot(210, 668, '#2E7D4F', -6).$foot(275, 650, '#E3A53A', -4).$foot(340, 630, '#E3A53A', 4)
        .$foot(800, 630, '#E3A53A', -4).$foot(865, 650, '#E3A53A', 4).$foot(930, 668, '#2E7D4F', 6).$foot(990, 698, '#2E7D4F', 12)
        // sunburst seal + ribbons (physical left)
        .'<path d="M135 380 L110 455 L140 440 L160 460 L170 390 Z" fill="#E8613A"/><path d="M195 380 L220 455 L190 440 L170 460 L160 390 Z" fill="#F08A4B"/>'
        .collect(range(0, 11))->map(fn ($i) => '<polygon fill="#F6C344" points="'.round(165 + 86 * sin($i * M_PI / 6), 1).','.round(320 - 86 * cos($i * M_PI / 6), 1).' '.round(165 + 58 * sin(($i + .5) * M_PI / 6), 1).','.round(320 - 58 * cos(($i + .5) * M_PI / 6), 1).' '.round(165 + 58 * sin(($i - .5) * M_PI / 6), 1).','.round(320 - 58 * cos(($i - .5) * M_PI / 6), 1).'"/>')->implode('')
        .'<circle cx="165" cy="320" r="64" fill="#E3A53A"/><circle cx="165" cy="320" r="56" fill="#FFFCF3"/>'
        .'</svg>';
    $bg = 'data:image/svg+xml;base64,'.base64_encode($svg);
    $starSvg = 'data:image/svg+xml;base64,'.base64_encode('<svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 24 24"><path d="M12 2l3 6.5 7 .8-5.2 4.8 1.4 7-6.2-3.6-6.2 3.6 1.4-7L2 9.3l7-.8z" fill="#F6C344" stroke="#E3A53A" stroke-width="1"/></svg>');
    $date = \App\Support\Ar::date(\Illuminate\Support\Carbon::parse($c->issued_at), false, false);
    $what = $medal ? 'خدت وسام «'.$medal['name'].'»' : 'خلّصت حفظ '.$c->achievement.' كلها';
@endphp
<html dir="rtl"><head><meta charset="utf-8"><style>
    @page { margin: 0; background-image: url("{{ $bg }}"); background-image-resize: 6; }
    body { font-family: cairo; color: #13261F; direction: rtl; }
    .abs { position: absolute; text-align: center; }
</style></head><body>
    <div class="abs" style="left: 60mm; right: 60mm; top: 22mm; font-size: 13pt; font-weight: bold">{{ $settings->get('dar_name') }} · خُطى</div>
    <div class="abs" style="left: 60mm; right: 60mm; top: 34mm; font-size: 50pt; font-weight: bold; color: #E8613A; line-height: 1.1">برافو يا بطل!</div>
    <div class="abs" style="left: 60mm; right: 60mm; top: 60mm; font-size: 15pt; color: #55645D">شهادة تقدير لـ</div>
    <div class="abs" style="left: 103mm; right: 103mm; top: 70mm; background-color: #FFF0C2; border-radius: 6mm; padding: 2mm 0; font-size: 34pt; font-weight: bold">{{ $child->name }}</div>
    {{-- seal text (physical left) --}}
    <div class="abs" style="left: 31mm; width: 30mm; top: 77mm; font-size: 14pt; font-weight: bold; line-height: 1.15">{{ $medal ? $medal['name'] : 'بطل' }}<br><span style="color: #E8613A">{{ $medal ? 'وسام' : 'الحفظ' }}</span></div>
    <div class="abs" style="left: 50mm; right: 50mm; top: 97mm; font-size: 19pt; font-weight: bold">{{ $what }}</div>
    <div class="abs" style="left: 110mm; right: 110mm; top: 110mm">@for ($i = 0; $i < 5; $i++)<img src="{{ $starSvg }}" style="width: 11mm; height: 11mm; margin: 0 1mm">@endfor</div>
    <div class="abs" style="left: 50mm; right: 50mm; top: 125mm; font-size: 14pt; color: #55645D">كمّل يا {{ $first }}، كل خطوة بتقرّبك من الجنة</div>
    <div class="abs" style="left: 92mm; right: 92mm; top: 142mm; background-color: #F3EEDF; border-radius: 5mm; padding: 2.5mm 0; font-size: 12pt">
        المحفّظ: <b>{{ $c->teacher_name ?: '—' }}</b> &nbsp;&nbsp;&nbsp; التاريخ: <b>{{ $date }}</b></div>
    <div class="abs" style="left: 235mm; width: 26mm; top: 140mm"><img src="{{ $qr }}" style="width: 16mm; height: 16mm"><div style="font-size: 7pt; color: #55645D" dir="ltr">{{ $c->code }}</div></div>
    <div class="abs" style="left: 30mm; right: 30mm; top: 197mm; font-size: 8.5pt; color: #FFFFFF">{{ config('khota.dedication') }}</div>
    <div class="abs" style="left: 30mm; right: 30mm; top: 202mm; font-size: 7pt; color: #E8F5E9">نظام من تصميم وتنفيذ AZ · az-eg.net · v{{ config('app.version') }}</div>
</body></html>
