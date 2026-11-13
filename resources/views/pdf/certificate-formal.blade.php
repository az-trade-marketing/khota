@php
    // UPDATE-07 W5 «شهادة تقدير» — board Certificate.dc.html, A4 landscape (297×210 mm = viewBox 1123×794 px)
    $star = fn ($cx, $cy, $r, $fill) => '<polygon fill="'.$fill.'" points="'.collect(range(0, 15))->map(fn ($i) => round($cx + ($i % 2 ? $r * .45 : $r) * sin($i * M_PI / 8), 1).','.round($cy - ($i % 2 ? $r * .45 : $r) * cos($i * M_PI / 8), 1))->implode(' ').'"/>';
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="1123" height="794" viewBox="0 0 1123 794">'
        .'<rect width="1123" height="794" fill="#123B2E"/>'
        .'<rect x="22" y="22" width="1079" height="750" fill="none" stroke="#C9A04A" stroke-width="2"/>';
    for ($x = 70; $x <= 1055; $x += 29) { $svg .= $star($x, 44, 7, '#E3B95C').$star($x, 750, 7, '#E3B95C'); }
    for ($y = 72; $y <= 722; $y += 29) { $svg .= $star(44, $y, 7, '#E3B95C').$star(1079, $y, 7, '#E3B95C'); }
    foreach ([[44, 44], [1079, 44], [44, 750], [1079, 750]] as [$cx, $cy]) { $svg .= $star($cx, $cy, 28, '#E3B95C').'<circle cx="'.$cx.'" cy="'.$cy.'" r="9" fill="#123B2E"/>'; }
    $svg .= '<rect x="66" y="66" width="991" height="662" fill="#FFFCF3" stroke="#C9A04A" stroke-width="2.5"/>'
        .'<rect x="76" y="76" width="971" height="642" fill="none" stroke="#C9A04A" stroke-width="1" stroke-dasharray="2 4"/>'
        .str_replace('<polygon', '<polygon opacity=".07"', $star(561, 420, 260, '#123B2E'))
        .'<line x1="420" y1="252" x2="540" y2="252" stroke="#9AA49E" stroke-width="1"/><line x1="584" y1="252" x2="704" y2="252" stroke="#9AA49E" stroke-width="1"/>'
        .$star(562, 252, 10, '#C9A04A')
        .'<line x1="360" y1="400" x2="764" y2="400" stroke="#C9A04A" stroke-width="2"/>'
        .'</svg>';
    $bg = 'data:image/svg+xml;base64,'.base64_encode($svg);
    $sealM = $medal ?: ['key' => 'seal', 'tier' => 'gold', 'icon' => 'none'];
    $sealSvg = 'data:image/svg+xml;base64,'.base64_encode(view('components.medal', ['m' => $sealM, 'size' => 160, 'locked' => false, 'attributes' => new \Illuminate\View\ComponentAttributeBag(['xmlns' => 'http://www.w3.org/2000/svg'])])->render());
    $date = \App\Support\Ar::date(\Illuminate\Support\Carbon::parse($c->issued_at), false, false);
    $logoName = $settings->get('dar_name');
@endphp
<html dir="rtl"><head><meta charset="utf-8"><style>
    @page { margin: 0; background-image: url("{{ $bg }}"); background-image-resize: 6; }
    body { font-family: cairo; color: #13261F; direction: rtl; }
    .abs { position: absolute; text-align: center; }
</style></head><body>
    {{-- seal (top-left in the RTL page = physical left) --}}
    <div class="abs" style="left: 28mm; top: 26mm; width: 43mm;"><img src="{{ $sealSvg }}" style="width: 43mm;"></div>
    @unless ($medal)
        <div class="abs" style="left: 28mm; top: 39mm; width: 43mm; color: #123B2E; font-weight: bold; font-size: 15pt; line-height: 1.2">{{ $seal[0] }}<br><span style="font-size: 10pt; font-weight: normal; color: #8A5A0B">{{ $seal[1] }}</span></div>
    @endunless
    <div class="abs" style="left: 60mm; right: 60mm; top: 24mm; font-size: 13pt; font-weight: bold; color: #123B2E">{{ $logoName }} · خُطى</div>
    {{-- the calligraphic title is a fixed image rendered once (Aref Ruqaa, OFL) — mPDF cannot shape that font --}}
    <div class="abs" style="left: 90mm; right: 90mm; top: 31mm;"><img src="{{ resource_path('pdf/cert-title.png') }}" style="height: 30mm"></div>
    <div class="abs" style="left: 40mm; right: 40mm; top: 76mm; font-size: 14pt; color: #55645D">تُمنح هذه الشهادة بكل فخر واعتزاز إلى</div>
    <div class="abs" style="left: 30mm; right: 30mm; top: 84mm; font-weight: bold; font-size: 36pt; color: #8A5A0B">{{ $child->name }}</div>
    <div class="abs" style="left: 45mm; right: 45mm; top: 112mm; font-size: 16pt; line-height: 1.9">
        @if ($medal)لحصوله على <b style="color: #123B2E">وسام «{{ $medal['name'] }}»</b> — {{ $medal['desc'] }}
        @else لإتمامه حفظ <b style="color: #123B2E">{{ $c->achievement }}</b>@if ($c->grade) بتقدير <b style="color: #8A5A0B">«{{ $c->grade }}»</b>@endif @endif
        @if ($c->avg_score !== null)<br>متوسط درجات التسميع <b>{{ \App\Support\Ar::num((float) $c->avg_score) }} من ١٠</b>@endif
    </div>
    <div class="abs" style="left: 45mm; right: 45mm; top: 138mm; font-size: 13pt; color: #55645D">بارك الله فيه وجعله من أهل القرآن</div>
    {{-- signatures: teacher (right) · group manager · date --}}
    <div class="abs" style="right: 52mm; width: 52mm; top: 154mm"><div style="font-size: 15pt; font-weight: bold; color: #123B2E">{{ $c->teacher_name ?: '—' }}</div><div style="border-top: 0.3mm solid #8A948F; font-size: 10.5pt; color: #55645D; padding-top: 1mm">المحفّظ</div></div>
    <div class="abs" style="right: 122mm; width: 52mm; top: 154mm"><div style="font-size: 15pt; font-weight: bold; color: #123B2E">{{ $c->manager_name ?: $logoName }}</div><div style="border-top: 0.3mm solid #8A948F; font-size: 10.5pt; color: #55645D; padding-top: 1mm">مسؤول المجموعة</div></div>
    <div class="abs" style="right: 186mm; width: 46mm; top: 156mm"><div style="font-size: 15pt; font-weight: bold; color: #123B2E">{{ $date }}</div><div style="border-top: 0.3mm solid #8A948F; font-size: 10.5pt; color: #55645D; padding-top: 1mm; margin-top: 2mm">التاريخ</div></div>
    <div class="abs" style="left: 32mm; width: 28mm; top: 146mm"><img src="{{ $qr }}" style="width: 22mm; height: 22mm"><div style="font-size: 8pt; color: #55645D" dir="ltr">{{ $c->code }}</div><div style="font-size: 7.5pt; color: #55645D">رقم الشهادة</div></div>
    <div class="abs" style="left: 30mm; right: 30mm; top: 178mm; font-size: 9pt; color: #8A7A4E">{{ config('khota.dedication') }} — خُطى</div>
    <div class="abs" style="left: 30mm; right: 30mm; top: 183mm; font-size: 7.5pt; color: #8A948F">نظام من تصميم وتنفيذ AZ · az-eg.net · v{{ config('app.version') }}</div>
</body></html>
