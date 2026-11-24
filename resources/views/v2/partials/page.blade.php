{{-- UPDATE-09 W2: ONE Mushaf page for the guided session — same page header, frame A, basmala, page number as the reader; today's
     ayat tinted and made of tappable words (data-w="ayah:word"), the rest of the page dimmed. Text only from the imported tables. --}}
@php($inRange = fn ($a, $w = null) => $a['s'] === $cfg['surah'] && $a['a'] >= $cfg['from'] && $a['a'] <= $cfg['to']
    && ($w === null || (($a['a'] > $cfg['from'] || $w >= $cfg['wf']) && ($a['a'] < $cfg['to'] || $w <= $cfg['wt']))))
<div class="bg-page border border-ornament rounded-[22px] px-3 pt-2 pb-2 flex flex-col" data-page="{{ $pg['page'] }}">
    <div class="flex justify-between items-center text-[13px] font-bold text-gold-ink pb-1">
        <span class="text-accent truncate">سورة {{ $quran->name($pg['surahs'][0]) }}</span>
        <span class="text-muted text-[14px]">{{ ar($pg['page']) }}</span>
        <span>الجزء {{ ar($pg['juz']) }}</span>
    </div>
    @php($runs = [])
    @foreach ($pg['ayat'] as $a)
        @php($a['a'] === 1 || ! $runs ? $runs[] = ['start' => $a['a'] === 1, 's' => $a['s'], 'ayat' => [$a]] : $runs[count($runs) - 1]['ayat'][] = $a)
    @endforeach
    <div class="font-quran leading-[2.25] text-quran khota-text">
        @foreach ($runs as $run)
            @if ($run['start'])
                <x-surah-frame :name="$quran->name($run['s'])" class="khota-band" />
                @if ($run['s'] !== 1 && $run['s'] !== 9)<div class="font-quran text-center {{ $run['s'] === $cfg['surah'] ? '' : 'v2-dim' }}" style="font-size: .9em">{{ $basmala }}</div>@endif
            @endif
            <div class="khota-flow text-justify">
            @foreach ($run['ayat'] as $a)
                @php($k = $a['s'].':'.$a['a'])
                @if ($inRange($a))
                    @php($ws = $words[$a['a']] ?? [])
                    <span data-k="{{ $k }}" data-today class="v2-today"><span data-t>@foreach ($ws as $wn => $wt)@php($glue = $loop->last ? '' : (preg_match('/^[\x{06D6}-\x{06DC}\x{06E9}]+$/u', $ws[$wn + 1] ?? '') ? "\u{202F}" : ' '))<span data-w="{{ $a['a'] }}:{{ $wn }}" class="{{ $inRange($a, $wn) ? 'v2-w' : 'v2-dim' }}">{{ $wt }}</span>{{ $glue }}@endforeach</span><span class="khota-ayah-mark text-ornament" data-mark="{{ $a['a'] }}" aria-label="آية {{ $a['a'] }}">&nbsp;۝{{ ar($a['a']) }}</span></span>
                @else
                    <span data-k="{{ $k }}" class="v2-dim"><span data-t>{{ preg_replace('/ (?=[\x{06D6}-\x{06DC}\x{06E9}]+(?: |$))/u', "\u{202F}", $a['t']) }}</span><span class="khota-ayah-mark text-ornament">&nbsp;۝{{ ar($a['a']) }}</span></span>
                @endif
            @endforeach
            </div>
        @endforeach
    </div>
    <div class="flex justify-between items-center pt-1 text-[13px]">
        <span class="text-muted">الملوّن = {{ $cfg['review'] ? 'مراجعة' : 'حفظ' }} النهارده ({{ ar($cfg['from']) }}{{ $cfg['to'] > $cfg['from'] ? ' – '.ar($cfg['to']) : '' }})</span>
        <span class="px-3 rounded-full border border-ornament text-gold-ink font-bold">{{ ar($pg['page']) }}</span>
    </div>
</div>
