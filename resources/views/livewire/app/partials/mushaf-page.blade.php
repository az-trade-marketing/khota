{{-- UPDATE-06 W4: ONE Mushaf page card — used by the Livewire page AND the instant client-side flip (/mushaf-page/{n}) --}}
            @php($qf = config('quran-fonts'))
            @php($glyph = fn (int $s) => mb_chr($qf['surah'][$s] ?? 0x20))
            {{-- UPDATE-03 W6 (design/Mushaf.png): KFGQPC surah title · الحزب · الجزء; band + calligraphic basmala at surah starts --}}
            @if ($flow && $pi)<div class="flex items-center my-3 text-[13px] text-muted font-sans" role="separator"><span class="flex-1 border-t border-line"></span><span class="mx-3">صفحة {{ ar($pg['page']) }}</span><span class="flex-1 border-t border-line"></span></div>@endif
            <div class="flex-1 min-w-0 bg-page border border-ornament rounded-[22px] px-3 sm:px-5 pt-2 pb-3 flex flex-col shadow-sm {{ $pi && ! $flow ? 'mr-2' : '' }}" data-page="{{ $pg['page'] }}" data-names="{{ collect($pg['surahs'])->map(fn ($s) => $quran->name($s))->implode(' · ') }}" data-s="{{ $pg['surahs'][0] }}" data-a="{{ $pg['ayat'][0]['a'] ?? 1 }}">
                <div class="flex justify-between items-center text-[13px] font-sans font-bold text-gold-ink pb-1 mb-1" aria-hidden="false">
                    {{-- UPDATE-06 W1: plain text (the 1.1 MB KFGQPC surah-name font is no longer loaded for every page header) --}}
                    {{-- UPDATE-06 W6: names shrink (ellipsis), page / juz never wrap — 3 short surahs on one page overflowed the phone width --}}
                    <span class="text-accent font-bold text-[1.2em] truncate min-w-0 flex-1 ml-2" title="{{ collect($pg['surahs'])->map(fn ($s) => 'سورة '.$quran->name($s))->implode(' · ') }}">{{ count($pg['surahs']) > 1 ? collect($pg['surahs'])->map(fn ($s) => $quran->name($s))->implode(' · ') : 'سورة '.$quran->name($pg['surahs'][0]) }}</span>
                    <span class="font-sans text-muted text-[14px] shrink-0 mx-2" aria-label="صفحة {{ $pg['page'] }}">{{ ar($pg['page']) }}</span>
                    {{-- UPDATE-04 W2: the rub/hizb start on this page = a small Quran Symbols glyph in the header (never an inline word); the ayah itself carries ۞ from the text --}}
                    @foreach (collect($pg['quarters'])->take(1) as $qk => $qv)
                        @php($qpart = ($qv - 1) % 4)
                        <span class="flex items-center text-ornament shrink-0 ml-2" title="{{ \App\Services\Quran\MushafData::quarterLabel($qv) }}" aria-label="{{ \App\Services\Quran\MushafData::quarterLabel($qv) }} — آية {{ ar((int) explode(':', $qk)[1]) }}">
                            <span class="kfg-inline font-qs" style="font-size: 1.7em" aria-hidden="true">{{ mb_chr([$qf['symbols']['hizb'], $qf['symbols']['rub'], $qf['symbols']['thumn'], $qf['symbols']['rub']][$qpart]) }}</span>
                            <span class="kfg-alt text-[11px] font-normal" aria-hidden="true">۞ {{ ['حزب', 'ربع', 'نصف', '¾'][$qpart] }}</span></span>
                    @endforeach
                    <span class="flex items-center shrink-0 whitespace-nowrap" aria-label="الجزء {{ $pg['juz'] }}">الجزء {{ ar($pg['juz']) }}</span>
                </div>
                {{-- W1: a small waqf mark that Tanzil writes as its own token («ۖ ۗ ۚ …») is glued to its word with U+202F (narrow
                     no-break, NOT a justification point, same length → word-highlight offsets unchanged); the stored text is untouched. --}}
                {{-- UPDATE-07 W1: ONE justified run PER SURAH (the band + basmala are blocks BETWEEN runs, never inside a justified
                     flow): the surah's last line is centred, never stretched; page-internal lines stay justified (justifyLast). --}}
                @php($runs = [])
                @foreach ($pg['ayat'] as $a)
                    @php($a['a'] === 1 || ! $runs ? $runs[] = ['start' => $a['a'] === 1, 's' => $a['s'], 'ayat' => [$a]] : $runs[count($runs) - 1]['ayat'][] = $a)
                @endforeach
                <div class="font-quran leading-[2.25] text-quran khota-text"
                     x-on:click="const el = $event.target.closest('[data-k]'); if (el) { sel = el.dataset.k; el.classList.add('khota-sel'); $wire.openAyah(el.dataset.k); }">
                    @foreach ($runs as $run)
                        @if ($run['start'])
                            <div class="khota-band relative text-center" role="heading" aria-level="2" aria-label="سورة {{ $quran->name($run['s']) }}">
                                <span class="kfg-block font-sh" style="font-size: min(6.2em, 21vw)" aria-hidden="true">{{ $glyph($run['s']) }}</span>
                                <span class="kfg-alt block bg-deep text-banner-gold rounded-[14px] py-1.5 font-bold" style="font-size: .8em">سورة {{ $quran->name($run['s']) }}</span>
                                @if ($audio)<button type="button" class="absolute top-0 bottom-0 left-1 w-11 font-sans text-base text-deep" aria-label="شغّل السورة" x-on:click.stop="$dispatch('khota-play', { surah: {{ $run['s'] }}, child: {{ ($kidMode || ! $child) ? 'null' : $child->id }} })">▶</button>@endif
                            </div>
                            @if ($run['s'] !== 1 && $run['s'] !== 9)
                                {{-- natural aspect, centred, ≤ ~80 % of the page width (the glyph is 8.23 em wide) — never justified / scaled --}}
                                <div class="kfg-alt khota-basmala-alt font-quran" style="font-size: .9em">{{ $basmala }}</div>
                                <div class="kfg-block font-qs text-quran khota-basmala" aria-label="بسم الله الرحمن الرحيم">{{ mb_chr($qf['symbols']['basmala']) }}</div>
                            @endif
                        @endif
                        @php($lastA = end($run['ayat']))
                        <div class="khota-flow text-justify" data-end="{{ $lastA['a'] === $quran->ayatCount($lastA['s']) ? 1 : 0 }}">
                        @foreach ($run['ayat'] as $a)
                            @php($k = $a['s'].':'.$a['a'])
                            @php($c = $overlayMap[$k] ?? 'none')
                            {{-- the marker is glued to the last word (no-break space, no break opportunity) — it can never start a line or sit alone;
                                 «ثبات الحفظ» colours the MARKER (no background blocks, no reflow when toggled) --}}
                            <span data-k="{{ $k }}" class="cursor-pointer{{ ($sheet ?? null) === $k ? ' khota-sel' : '' }}"><span data-t>{{ preg_replace('/ (?=[\x{06D6}-\x{06DC}\x{06E9}]+(?: |$))/u', "\u{202F}", $a['t']) }}</span><span class="khota-ayah-mark {{ $overlay && $c !== 'none' ? $dot[$c] : 'text-ornament' }}" aria-label="آية {{ $a['a'] }}{{ $overlay && $c !== 'none' ? ' — '.['strong' => 'متين', 'review' => 'محتاجة مراجعة', 'weak' => 'بدأ ينساها'][$c] : '' }}">&nbsp;۝{{ ar($a['a']) }}</span></span>
                        @endforeach
                        </div>
                    @endforeach
                </div>
            </div>
