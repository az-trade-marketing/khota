{{-- UPDATE-07 W5 a medal from the approved board (Medals.dc.html): 16-point rosette + 2 ribbons + icon; tier colours from
     config/medals.php; locked = grey + faded (the board's footnote). Inline SVG — no image downloads. --}}
@props(['m', 'size' => 120, 'locked' => false])
@php($t = config('medals.tiers')[$m['tier']] ?? config('medals.tiers.gold'))
@php($uid = 'md'.$m['key'].mt_rand(100, 999))
@php($c = $t['stops'])
<svg width="{{ $size }}" height="{{ round($size * 190 / 160) }}" viewBox="0 0 160 190" aria-hidden="true" focusable="false" {{ $attributes->merge(['style' => $locked ? 'filter: grayscale(1); opacity: .38' : '']) }}>
    <defs>
        <radialGradient id="{{ $uid }}r" cx="40%" cy="35%" r="70%"><stop offset="0" stop-color="{{ $c[0] }}"/><stop offset=".55" stop-color="{{ $c[1] }}"/><stop offset="1" stop-color="{{ $c[2] }}"/></radialGradient>
        <linearGradient id="{{ $uid }}f" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#FFFFFF"/><stop offset="1" stop-color="{{ $c[0] }}"/></linearGradient>
    </defs>
    <path d="M50 100 L32 182 L58 168 L74 188 L84 112 Z" fill="{{ $t['ribbon'][0] }}"/>
    <path d="M110 100 L128 182 L102 168 L86 188 L76 112 Z" fill="{{ $t['ribbon'][1] }}"/>
    <path d="M58 168 L50 100 M102 168 L110 100" stroke="{{ $c[1] }}" stroke-width="3"/>
    <polygon points="80,4 96.6,33.9 129.5,24.5 120.1,57.4 150,74 120.1,90.6 129.5,123.5 96.6,114.1 80,144 63.4,114.1 30.5,123.5 39.9,90.6 10,74 39.9,57.4 30.5,24.5 63.4,33.9" fill="url(#{{ $uid }}r)"/>
    <circle cx="80" cy="74" r="50" fill="url(#{{ $uid }}f)" stroke="{{ $c[2] }}" stroke-width="3"/>
    <circle cx="80" cy="74" r="43" fill="none" stroke="{{ $c[1] }}" stroke-width="1.5" stroke-dasharray="2 3"/>
    <g transform="translate(80,74) scale(1.15)">
        @switch($m['icon'])
            @case('feet')<g fill="{{ $c[2] }}"><ellipse cx="-12" cy="6" rx="8" ry="12"/><circle cx="-17" cy="-10" r="2.6"/><circle cx="-12" cy="-12" r="2.8"/><circle cx="-7" cy="-10" r="2.6"/><ellipse cx="12" cy="-2" rx="8" ry="12"/><circle cx="7" cy="-18" r="2.6"/><circle cx="12" cy="-20" r="2.8"/><circle cx="17" cy="-18" r="2.6"/></g>@break
            @case('flame')<path d="M0 -24 C 10 -10 18 -4 18 8 A 18 18 0 0 1 -18 8 C -18 -2 -10 -6 -6 -14 C -4 -6 0 -4 2 -2 C 4 -10 2 -16 0 -24 Z" fill="{{ $c[2] }}"/>@break
            @case('calendar')<g fill="none" stroke="{{ $c[2] }}" stroke-width="4" stroke-linecap="round"><rect x="-20" y="-16" width="40" height="36" rx="6"/><path d="M-20 -4 H20 M-10 -22 V-12 M10 -22 V-12"/><path d="M-9 8 l6 6 l12 -12"/></g>@break
            @case('mic')<g fill="none" stroke="{{ $c[2] }}" stroke-width="4" stroke-linecap="round"><rect x="-7" y="-24" width="14" height="28" rx="7"/><path d="M-16 0 a16 16 0 0 0 32 0 M0 16 V24"/><path d="M10 14 l5 5 l10 -12"/></g>@break
            @case('book')<path d="M0 -14 C -8 -20 -18 -20 -24 -18 V18 C -18 16 -8 16 0 22 C 8 16 18 16 24 18 V-18 C 18 -20 8 -20 0 -14 Z M0 -14 V22" fill="none" stroke="{{ $c[2] }}" stroke-width="4" stroke-linejoin="round"/>@break
            @case('mountain')<path d="M-24 18 L-6 -14 L4 2 L10 -6 L24 18 Z" fill="{{ $c[2] }}"/><path d="M-6 -14 l-4 7 h8 z" fill="#FFFFFF"/>@break
            @case('shield')<path d="M0 -24 L20 -16 V2 C20 14 10 22 0 26 C-10 22 -20 14 -20 2 V-16 Z" fill="none" stroke="{{ $c[2] }}" stroke-width="4"/><path d="M-9 1 l6 6 l12 -12" fill="none" stroke="{{ $c[2] }}" stroke-width="4" stroke-linecap="round"/>@break
            @case('crown')<path d="M-24 14 L-20 -12 L-8 2 L0 -18 L8 2 L20 -12 L24 14 Z" fill="{{ $c[2] }}"/><rect x="-24" y="16" width="48" height="6" rx="2" fill="{{ $c[2] }}"/>@break
        @endswitch
    </g>
</svg>
