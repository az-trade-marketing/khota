@extends('layouts.app')
@push('head')
    @vite(['resources/js/tasmee.js'])
@endpush
@section('content')
<script type="application/json" id="tasmee-cfg">@json($cfg)</script>
<div class="space-y-3.5" x-data="khotaTasmee(JSON.parse(document.getElementById('tasmee-cfg').textContent))">
    <div class="flex justify-between items-center">
        <div class="flex flex-col">
            <h1 class="m-0 text-xl font-bold">{{ $multi ? 'تسميع مجمّع ('.ar(count($parts)).' أجزاء)' : 'تسميع: سورة '.$name }}</h1>
            <span class="text-sm text-muted">{{ $child->name }} · {{ collect($parts)->map(fn ($p) => ($multi ? $p['name'].' ' : 'آية ').ar($p['from']).($p['from'] !== $p['to'] ? '–'.ar($p['to']) : ''))->implode(' + ') }}</span>
        </div>
        <x-help screen="tasmee" class="ml-2 mr-auto" />
    <a href="{{ route('app.tasmeeat', $child) }}" class="min-h-[44px] px-3 flex items-center text-sm font-bold text-accent underline">تسميعاتي السابقة</a>
        <div class="flex flex-col items-center text-white rounded-card px-3 py-2 min-w-[64px]" :style="'background:' + badge()" role="status" aria-live="polite">
            <span class="text-[22px] font-bold leading-7" x-text="ar(score())"></span>
            <span class="text-[11px]" x-text="grade(score())"></span>
            <span class="text-[10px]" x-show="adj !== 0" x-cloak x-text="'آلي ' + ar(auto())"></span>
        </div>
    </div>

    {{-- UPDATE-01 W12: guided steps --}}
    <ol class="flex list-none p-0 m-0 -mx-0.5" aria-label="خطوات التسميع">
        @foreach ([1 => 'مين؟', 2 => 'هيسمّع إيه؟', 3 => 'اسمع وعلّم الأخطاء', 4 => 'النتيجة والحفظ'] as $n => $l)
            <li class="flex-1 mx-0.5">
                <button type="button" class="w-full min-h-[48px] rounded-btn px-1 flex flex-col items-center justify-center text-xs font-bold border-[1.5px]"
                        :class="{{ $n }} === 1 || st > {{ $n }} ? 'bg-mint border-mint text-accent' : (st === {{ $n }} ? 'bg-deep border-deep text-on-deep' : 'bg-surface border-pill-line text-muted')"
                        :aria-current="st === {{ $n }} ? 'step' : null"
                        x-on:click="@if ($n === 1) window.location = '{{ route('app.plan', $child) }}' @else if (!saved) st = {{ $n }} @endif">
                    <span class="text-base leading-5">{{ ar($n) }}</span><span class="leading-4 text-center">{{ $l }}</span>
                </button>
            </li>
        @endforeach
    </ol>

    {{-- step 2 summary (collapsed) --}}
    <div x-show="st !== 2" class="bg-surface rounded-btn px-3 py-2 flex items-center">
        @if ($multi)
            <div class="flex-1 text-sm leading-6">@foreach ($parts as $p)<div><b>{{ $p['name'] }}</b> {{ ar($p['from']) }}{{ $p['from'] !== $p['to'] ? '–'.ar($p['to']) : '' }} · {{ \App\Models\Recitation::KINDS[$p['kind']] ?? '' }}</div>@endforeach</div>
        @else
        <div class="flex-1 text-base"><b>سورة {{ $name }}</b> · آية {{ ar($from) }}{{ $from !== $to ? '–'.ar($to) : '' }} · <span x-text="kinds[kind]"></span></div>
        @endif
        <button type="button" x-show="!saved" class="min-h-[48px] px-4 rounded-btn border border-accent text-accent text-sm font-bold" x-on:click="st = 2">غيّر</button>
    </div>

    @if ($recordingUrl)
        <div class="bg-surface rounded-btn p-2.5 space-y-1 sticky top-[84px] z-10 border border-gold">
            <div class="text-sm font-bold">تسجيل من البيت — اسمع واضغط الأخطاء زي العادة</div>
            <audio src="{{ $recordingUrl }}" controls preload="metadata" class="w-full"></audio>
        </div>
    @endif

    <div x-show="st === 2" x-cloak class="space-y-3">
    {{-- UPDATE-04 W5: pick one plan item, or tick several and recite them together (one session, results per part) --}}
    @if (count($queue) > 0)
        @php($cur = collect($parts)->map(fn ($p) => $p['s'].':'.$p['from'].'-'.$p['to'])->all())
        <form class="bg-surface rounded-btn p-2.5 space-y-1" x-data="{ n: {{ collect($queue)->filter(fn ($q) => in_array($q['surah'].':'.$q['from'].'-'.$q['to'], $cur, true))->count() }} }"
              x-on:submit.prevent="const v = [...$el.querySelectorAll('input[name=pick]:checked')].map((i) => i.value); if (v.length) window.location = '{{ route('app.tasmee', $child) }}?items=' + v.join(',')">
            <div class="text-sm font-bold">من خطة النهارده</div>
            @foreach ($queue as $q)
                @php($v = $q['surah'].':'.$q['from'].'-'.$q['to'].':'.$q['kind'])
                <label class="flex items-center min-h-[48px] px-1 rounded-btn hover:bg-paper cursor-pointer">
                    <input type="checkbox" name="pick" value="{{ $v }}" class="w-5 h-5 ml-3 accent-[#1E6B47]" @checked(in_array($q['surah'].':'.$q['from'].'-'.$q['to'], $cur, true)) x-on:change="n += $event.target.checked ? 1 : -1">
                    <span class="flex-1 text-[15px]"><b>{{ $q['name'] }}</b> {{ ar($q['from']) }}{{ $q['from'] !== $q['to'] ? '–'.ar($q['to']) : '' }}</span>
                    <span class="text-xs text-muted">{{ \App\Models\Recitation::KINDS[$q['kind']] ?? '' }}</span>
                </label>
            @endforeach
            <button class="w-full min-h-[52px] rounded-btn bg-deep text-on-deep font-bold disabled:opacity-50" :disabled="n < 1" x-text="n > 1 ? (n === 2 ? 'سمّع الاتنين مع بعض' : 'سمّع الـ' + window.khotaDigits(n) + ' مع بعض') : 'سمّع ده'"></button>
        </form>
        <div class="text-center text-xs text-muted">أو اختار آيات بنفسك</div>
    @endif
    {{-- range --}}
    <form method="GET" action="{{ route('app.tasmee', $child) }}" class="bg-surface rounded-btn p-2.5 space-y-2">
        <div class="flex items-center">
            <select name="surah" aria-label="السورة" class="flex-1 min-h-[48px] rounded-btn border border-pill-line bg-surface px-2 text-sm" onchange="this.form.from.value=1;this.form.to.value='';this.form.submit()">
                @foreach ($surahs as $s)<option value="{{ $s['n'] }}" @selected($s['n'] === $surah)>{{ ar($s['n']) }} · {{ $s['name'] }}</option>@endforeach
            </select>
            <label class="text-xs text-muted mr-2">من</label>
            <input name="from" type="number" min="1" max="{{ $count }}" value="{{ $from }}" class="w-16 min-h-[48px] rounded-btn border border-pill-line px-1 mr-1 text-center" aria-label="من آية">
            <label class="text-xs text-muted mr-2">لـ</label>
            <input name="to" type="number" min="1" max="{{ $count }}" value="{{ $to }}" class="w-16 min-h-[48px] rounded-btn border border-pill-line px-1 mr-1 text-center" aria-label="لآية">
            <button class="min-h-[48px] px-3 mr-1 rounded-btn border border-accent text-accent text-sm font-bold">عرض</button>
        </div>
        <button type="button" class="w-full min-h-[48px] rounded-btn border border-dashed border-accent text-accent text-sm font-bold"
            x-on:click="const f = $el.form, t = f.to.value || f.from.value; const add = f.surah.value + ':' + f.from.value + '-' + t + ':' + kind;
                const cur = (cfg.parts || []).map((p) => p.s + ':' + p.from + '-' + p.to + ':' + p.kind); if (cur.indexOf(add) < 0 && cur.length < 6) cur.push(add); window.location = '{{ route('app.tasmee', $child) }}?items=' + cur.join(',')">+ ضيف الآيات دي للتسميع ده (تسمّعهم مع بعض)</button>
        @if (count($segments) > 1)
            <div class="flex flex-wrap -m-[3px]">
                @foreach ($segments->unique(fn ($g) => $g['from'].'-'.$g['to']) as $g)
                    <a href="{{ route('app.tasmee', [$child, 'surah' => $surah, 'from' => $g['from'], 'to' => $g['to']]) }}"
                       class="m-[3px] min-h-[48px] px-2.5 flex items-center rounded-full text-xs font-bold border-[1.5px] {{ $g['from'] === $from && $g['to'] === $to ? 'bg-deep border-deep text-on-deep' : 'bg-surface border-pill-line' }}">{{ ar($g['from']) }}{{ $g['from'] !== $g['to'] ? '–'.ar($g['to']) : '' }}</a>
                @endforeach
            </div>
        @endif
    </form>

    {{-- kind --}}
    <div x-show="!multi" class="text-sm font-bold">نوع التسميع</div>
    <div x-show="!multi" class="flex flex-wrap -m-[3px]">
        @foreach (\App\Models\Recitation::KINDS as $k => $l)
            <button type="button" class="m-[3px] min-h-[48px] px-4 rounded-full text-[13px] font-bold border-[1.5px]" :class="kind === '{{ $k }}' ? 'bg-deep border-deep text-on-deep' : 'bg-surface border-pill-line'" x-on:click="kind = '{{ $k }}'">{{ $l }}</button>
        @endforeach
    </div>
    <button type="button" class="w-full min-h-[52px] rounded-btn bg-deep text-on-deep text-base font-bold" x-on:click="st = 3">يلا نسمّع</button>
    </div>

    <div x-show="st === 3" class="space-y-3">
    <div x-show="hint" x-cloak class="bg-gold-soft rounded-btn px-3 py-2.5 flex items-start text-base">
        <span class="flex-1">اضغط على الآية اللي فيها غلطة، وبعدين اختار نوع الغلطة. (اضغط مطوّل على الآية لو عايز تحدد الكلمة)</span>
        <button type="button" class="min-h-[48px] min-w-[48px] text-sm font-bold text-gold-ink" x-on:click="hideHint()" aria-label="خلاص فهمت">فهمت</button>
    </div>
    <div x-show="restored" x-cloak class="bg-mint text-accent rounded-btn px-3 py-2 text-sm flex items-center">
        <span class="flex-1">رجّعنا الأخطاء اللي كنت علّمتها قبل كده (مسودة).</span>
        <button type="button" class="min-h-[48px] px-2 font-bold underline" x-on:click="errs = []; adj = 0; restored = false">ابدأ من الأول</button>
    </div>

    @if (! empty($selfMode))
        {{-- UPDATE-03 W4 «سمّع لنفسك»: the text is hidden while you recite — reveal ayah by ayah, tap your own mistakes.
             Optional voice recording stays in this browser only (never uploaded) to replay against the text. --}}
        <div class="bg-mint rounded-card p-3 text-sm leading-6 space-y-2" x-data="{ rec: null, chunks: [], url: '', on: false,
                start() { navigator.mediaDevices.getUserMedia({ audio: true }).then((s) => { this.chunks = []; this.rec = new MediaRecorder(s); this.rec.ondataavailable = (e) => this.chunks.push(e.data);
                    this.rec.onstop = () => { s.getTracks().forEach((t) => t.stop()); if (this.url) URL.revokeObjectURL(this.url); this.url = URL.createObjectURL(new Blob(this.chunks)); }; this.rec.start(); this.on = true }).catch(() => {}) },
                stop() { if (this.rec) this.rec.stop(); this.on = false } }">
            <div><b>سمّع لنفسك:</b> الآيات مستخبية — سمّع من حفظك، وبعدين دوس «اظهر الآية» وعلّم غلطاتك بنفسك. التسميع بيتسجل «ذاتي».</div>
            <div class="flex items-center flex-wrap -m-1">
                <button type="button" x-show="!on" class="m-1 min-h-[48px] px-4 rounded-btn bg-surface border border-accent text-accent font-bold" x-on:click="start()">🎙 سجّل صوتك (اختياري)</button>
                <button type="button" x-show="on" x-cloak class="m-1 min-h-[48px] px-4 rounded-btn bg-red text-white font-bold" x-on:click="stop()">⏹ وقّف التسجيل</button>
                <audio x-show="url" x-cloak :src="url" controls class="m-1 max-w-full"></audio>
            </div>
        </div>
    @endif
    @if ($voice)
        {{-- UPDATE-04 W7 «سمّع بصوتك»: record from memory (text hidden) → our server evaluates → a human reviews --}}
        <script type="application/json" id="voice-cfg">@json($voice)</script>
        <details class="bg-surface rounded-card border border-line" x-data="khotaVoice(JSON.parse(document.getElementById('voice-cfg').textContent))">
            <summary class="min-h-[56px] px-4 flex items-center cursor-pointer font-bold text-[16px]">🎙 سمّع بصوتك <span class="text-xs text-muted font-normal mr-2">— البرنامج يصحّح، وبعدين {{ $selfMode ? 'تراجع بنفسك' : 'المحفظ أو ولي الأمر يراجع' }}</span></summary>
            <div class="px-4 pb-4 space-y-3">
                @if (! $voice['consent'])
                    <div class="bg-gold-soft rounded-btn p-3 text-sm leading-6">
                        تسجيل صوت {{ $child->name }} محتاج موافقة ولي الأمر. الصوت بيفضل على سيرفر «خُطى» بس (مش بيتبعت لأي جهة)، وبيتمسح بعد ٣٠ يوم، ويفضل التصحيح بس.
                        @if ($voice['guardian'])
                            <form method="POST" action="{{ $voice['consentUrl'] }}" class="mt-2">@csrf<input type="hidden" name="on" value="1">
                                <button class="min-h-[48px] px-4 rounded-btn bg-deep text-on-deep font-bold">أوافق</button></form>
                        @else
                            <div class="mt-1 font-bold">اطلب من ولي الأمر يوافق من الشاشة دي.</div>
                        @endif
                    </div>
                @else
                    <template x-if="!supported()"><div class="text-sm text-red">الموبايل ده مش بيدعم التسجيل من المتصفح.</div></template>
                    <div x-show="st === 'idle' || st === 'err'" class="text-sm text-muted leading-6">الآيات هتستخبى. اضغط «ابدأ» وسمّع من حفظك ({{ $multi ? 'كل الأجزاء ورا بعض' : 'المدى ده' }})، وبعدين «خلصت». أقصى حاجة ١٠ دقايق.</div>
                    <button type="button" x-show="(st === 'idle' || st === 'err') && supported()" class="w-full min-h-[60px] rounded-btn bg-deep text-on-deep text-[18px] font-bold" x-on:click="hideTxt = true; start()">🎙 ابدأ</button>
                    <div x-show="st === 'rec'" x-cloak class="space-y-2">
                        <div class="flex items-center"><span class="w-3 h-3 rounded-full bg-red animate-pulse ml-2"></span><span class="font-bold text-[20px]" x-text="clock()"></span>
                            <div class="flex-1 h-3 bg-track rounded-full overflow-hidden mr-3" role="meter" aria-label="مستوى الصوت"><div class="h-3 bg-green rounded-full transition-all" :style="'width:' + Math.round(level * 100) + '%'"></div></div></div>
                        <button type="button" class="w-full min-h-[60px] rounded-btn bg-red text-white text-[18px] font-bold" x-on:click="stop()">⏹ خلصت</button>
                    </div>
                    <div x-show="st === 'saved'" x-cloak class="bg-mint rounded-btn p-3 text-sm leading-6"><b>اتحفظ التسجيل على الموبايل ✓</b> — <span x-show="!wifi">مفيش نت دلوقتي، وهيترفع لوحده أول ما النت يرجع، وبعدين يتصحح وتوصلك النتيجة.</span><span x-show="wifi">«توفير البيانات» شغال وإنت على باقة الموبايل — هيترفع لوحده أول ما تتصل بـ Wi-Fi.</span>
                    <button type="button" x-show="wifi" class="block mt-1 min-h-[44px] font-bold text-accent underline" x-on:click="sendNow()">ارفعه دلوقتي على الباقة</button></div>
                    <div x-show="st === 'up'" x-cloak class="text-sm">بيترفع… <b x-text="ar(pct) + '٪'"></b></div>
                    <div x-show="st === 'wait'" x-cloak class="text-sm leading-6" x-data="{ t: 0 }" x-init="setInterval(() => t++, 1000)"><b>بيتحلل…</b> <span x-text="(t, left() > 0 ? 'حوالي ' + ar(left()) + ' ثانية' : 'خلاص قرّب')"></span><span x-show="ahead > 0" x-text="' · قبلك ' + ar(ahead)"></span>
                        <div class="h-2 bg-track rounded-full overflow-hidden mt-1"><div class="h-2 bg-green rounded-full transition-all" :style="(t, 'width:' + Math.min(95, Math.round((1 - left() / Math.max(1, eta)) * 100)) + '%')"></div></div>
                        <div class="text-xs text-muted mt-1">النتيجة هتفتح لوحدها. لو قفلت، هيوصلك تنبيه «نتيجة التسميع جاهزة»، وتلاقيها في «تسميعاتي السابقة».</div></div>
                    <a x-show="st === 'done'" x-cloak :href="url" class="flex min-h-[56px] items-center justify-center rounded-btn bg-gold text-on-gold font-bold text-[17px]">التصحيح جاهز — راجعه</a>
                    <div x-show="msg" x-cloak role="alert" class="text-sm text-red" x-text="msg"></div>
                @endif
            </div>
        </details>
    @endif
    {{-- UPDATE-03 W7 (design/Tasmee.png): ONE ayah card — tap the wrong word, pick the error type; tools + next/previous --}}
    <div x-init="if (sel < 0) { sel = 0; expanded = 0 }">
        <div class="flex items-center justify-between mb-2">
            <span class="text-[15px] text-muted" x-text="multi ? ('سورة ' + partOf(cur()).name + ' ' + ar(partOf(cur()).from) + '–' + ar(partOf(cur()).to) + ' · ' + (kinds[partOf(cur()).kind] || '') + ' · جزء ' + ar((cfg.blocks[cur()].pi || 0) + 1) + ' من ' + ar(cfg.parts.length)) : ('سورة ' + cfg.name + ' ' + ar(cfg.from) + ' – ' + ar(cfg.to))"></span>
            <span class="rounded-full bg-gold-soft text-gold-ink font-bold px-4 py-1.5 text-[15px]" x-text="'آية ' + ar(cur() + 1) + ' من ' + ar(cfg.blocks.length)"></span>
        </div>
        <div class="h-2.5 bg-track rounded-full overflow-hidden mb-3" aria-hidden="true"><div class="h-2.5 bg-green rounded-full transition-all" :style="'width:' + Math.round((cur() + 1) / cfg.blocks.length * 100) + '%'"></div></div>
        <template x-for="(b, i) in cfg.blocks" :key="i">
            <div x-show="cur() === i" class="bg-page border border-line rounded-[26px] p-5 sm:p-6 min-h-[320px] flex flex-col">
                <div class="flex items-center text-[15px] text-muted mb-3 font-sans"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="ml-2" aria-hidden="true"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
                    <span x-text="b.part ? ('آية ' + ar(b.a) + ' — جزء ' + ar(b.part) + ' من ' + ar(b.parts)) : 'المس الكلمة اللي غلط فيها'"></span></div>
                <div class="font-quran text-[30px] leading-[2.1] flex flex-wrap -mx-1" :class="hideTxt ? 'khota-blur' : ''" dir="rtl">
                    <template x-for="(w, k) in b.w" :key="k">
                        <button type="button" class="mx-0.5 my-0.5 px-1.5 rounded-[10px] min-h-[48px]" x-on:click="pickWord(i, k)"
                            :class="(word === k && sel === i ? 'bg-gold-soft ' : '') + (wordHas(i, k) ? 'underline decoration-[3px] underline-offset-8' : '')"
                            :style="wordHas(i, k) ? 'text-decoration-color:' + wordHas(i, k).col + ';background:' + wordHas(i, k).col + '22' : ''" x-text="w"></button>
                    </template>
                    <span class="text-ornament text-[22px] self-center mx-1" x-text="'۝' + ar(b.a)"></span>
                </div>
                <div class="flex flex-wrap -m-1 mt-3 font-sans">
                    <template x-for="t in cfg.types" :key="t.id">
                        <button type="button" class="m-1 min-h-[48px] px-4 rounded-full text-[16px] font-bold border-2" x-on:click="add(t)"
                            :style="'border-color:' + t.col + ';color:' + (countOf(t) ? '#fff' : t.col) + ';background:' + (countOf(t) ? t.col : 'transparent')"
                            x-text="t.n + ' ' + ar(countOf(t))"></button>
                    </template>
                </div>
                <div class="mt-auto pt-4 border-t border-dashed border-line flex items-end justify-between font-sans">
                    <span class="text-[16px] text-muted">الدرجة لحد دلوقتي</span>
                    <span class="text-[34px] font-bold leading-none" :style="'color:' + badge()" x-text="ar(score())"></span>
                </div>
            </div>
        </template>
        <div class="grid grid-cols-3 gap-3 mt-3 font-sans">
            <button type="button" class="min-h-[76px] rounded-[20px] bg-surface border border-line flex flex-col items-center justify-center text-[15px] font-bold" x-on:click="hideTxt = !hideTxt" :aria-pressed="hideTxt ? 'false' : 'true'">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12zM12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z"/></svg>
                <span x-text="hideTxt ? 'اظهر الآية' : 'خبّي الآية'"></span></button>
            <button type="button" class="min-h-[76px] rounded-[20px] bg-surface border border-line flex flex-col items-center justify-center text-[15px] font-bold"
                x-on:click="$dispatch('khota-play', { surah: cfg.blocks[cur()].s || cfg.surah, from: cfg.blocks[cur()].a, to: cfg.blocks[cur()].a, child: cfg.child })">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M11 5L6 9H2v6h4l5 4zM15.5 8.5a5 5 0 0 1 0 7"/></svg>اسمع الآية</button>
            <button type="button" class="min-h-[76px] rounded-[20px] bg-surface border border-line flex flex-col items-center justify-center text-[15px] font-bold disabled:opacity-40" x-on:click="undo()" :disabled="!errs.length">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7M3 4v5h5"/></svg>تراجع</button>
        </div>
        <div class="flex mt-3 font-sans">
            <button type="button" class="min-h-[60px] flex-1 rounded-[18px] border-2 border-accent text-accent text-[18px] font-bold disabled:opacity-40" x-on:click="go(-1)" :disabled="cur() === 0">› السابقة</button>
            <button type="button" x-show="cur() < cfg.blocks.length - 1" class="min-h-[60px] flex-[2] mr-3 rounded-[18px] bg-deep text-on-deep text-[18px] font-bold" x-on:click="go(1)">الآية التالية ‹</button>
            <button type="button" x-show="cur() === cfg.blocks.length - 1" class="min-h-[60px] flex-[2] mr-3 rounded-[18px] bg-gold text-on-gold text-[18px] font-bold" x-on:click="st = 4">خلص — شوف النتيجة</button>
        </div>
    </div>
    </div>

    <div x-show="st === 4" x-cloak class="space-y-3">
    <div class="bg-surface rounded-card p-4 flex flex-col items-center" role="status" aria-live="polite">
        <span class="text-sm text-muted" x-text="multi ? 'الدرجة المجمّعة' : 'الدرجة'"></span>
        <span class="text-[48px] font-bold leading-[56px]" :style="'color:' + badge()" x-text="ar(score())"></span>
        <span class="text-xl font-bold" x-text="grade(score())"></span>
        <span class="text-sm text-muted" x-text="errs.length ? ar(errs.length) + ' غلطة' : 'من غير ولا غلطة'"></span>
        <span class="text-xs text-muted" x-show="adj !== 0" x-cloak x-text="'آلي ' + ar(auto())"></span>
    </div>

    {{-- UPDATE-04 W5: each part keeps its own score (and its own plan item / segment strength) --}}
    <div x-show="multi" x-cloak class="bg-surface rounded-btn divide-y divide-line">
        <template x-for="(p, pi) in (cfg.parts || [])" :key="pi">
            <div class="flex items-center min-h-[52px] px-3">
                <span class="flex-1 text-[15px]"><b x-text="p.name"></b> <span x-text="ar(p.from) + (p.from !== p.to ? '–' + ar(p.to) : '')"></span>
                    <span class="text-xs text-muted" x-text="' · ' + (kinds[p.kind] || '')"></span></span>
                <span class="text-xs text-muted ml-2" x-text="grade(partScore(pi))"></span>
                <span class="text-lg font-bold min-w-[44px] text-left" x-text="ar(partScore(pi))"></span>
            </div>
        </template>
    </div>

    {{-- adjust row --}}
    <div class="bg-surface rounded-btn px-3 py-2.5" x-show="cfg.limit === null || cfg.limit > 0">
        <div class="flex items-center">
            <div class="flex-1 flex flex-col">
                <span class="text-sm font-bold">تعديل الدرجة</span>
                <span class="text-xs text-muted" x-text="cfg.limit === null ? 'بدون حد أقصى' : 'المحفظ أو ولي الأمر يقدر يعدّل لحد ' + ar(cfg.limit) + ' درجة'"></span>
            </div>
            <button type="button" x-on:click="step(-0.25)" aria-label="تقليل الدرجة" class="w-12 h-12 border-[1.5px] border-accent bg-surface text-accent rounded-btn text-xl font-bold">−</button>
            <span class="min-w-[68px] text-center text-sm font-bold" x-text="adjLabel()"></span>
            <button type="button" x-on:click="step(0.25)" aria-label="زيادة الدرجة" class="w-12 h-12 border-[1.5px] border-accent bg-surface text-accent rounded-btn text-xl font-bold">+</button>
        </div>
        <div x-show="adj !== 0" x-cloak class="mt-2">
            <div class="flex flex-wrap -m-[3px]">
                <template x-for="r in cfg.reasons" :key="r">
                    <button type="button" class="m-[3px] min-h-[48px] px-2.5 rounded-full text-xs font-bold border-[1.5px]" :class="reason === r ? 'bg-deep border-deep text-on-deep' : 'bg-surface border-pill-line'" x-on:click="reason = r; if (saved) adjustSaved()" x-text="r"></button>
                </template>
            </div>
            <input x-show="reason === 'أخرى'" x-model="note" x-on:change="if (saved) adjustSaved()" maxlength="255" placeholder="السبب" class="mt-2 w-full min-h-[48px] rounded-btn border border-pill-line px-3 text-sm">
            <button type="button" class="mt-1 text-xs text-muted underline" x-on:click="resetAdj()">رجّع الدرجة الآلية</button>
        </div>
    </div>

    <details class="bg-surface rounded-btn px-3 py-2"><summary class="text-sm font-bold cursor-pointer min-h-[48px]">ملاحظات</summary>
        <textarea x-model="notes" rows="2" maxlength="1000" class="mt-2 w-full rounded-btn border border-pill-line px-3 py-2 text-sm" aria-label="ملاحظات"></textarea>
    </details>

    <div class="flex" x-show="!saved">
        <button type="button" x-on:click="st = 3" class="min-h-[52px] flex-1 border-[1.5px] border-accent bg-transparent text-accent rounded-btn text-base font-bold">رجوع للآيات</button>
        <button type="button" x-on:click="save()" :disabled="busy" class="min-h-[52px] flex-[2] mr-2 bg-deep text-on-deep rounded-btn text-base font-bold disabled:opacity-60">حفظ</button>
    </div>
    <div x-show="msg" x-cloak role="alert" class="bg-red-soft text-red rounded-btn p-3 text-sm" x-text="msg"></div>
    <div x-show="saved" x-cloak role="status" class="bg-mint text-accent rounded-btn p-3 text-sm space-y-2">
        <div x-show="!queued">اتسجل التسميع ✓ — الخريطة والتقييم اتحدثوا، وولي الأمر هيوصله التقرير.</div>
        <div x-show="queued">مفيش نت دلوقتي — التسميع اتحفظ على الموبايل، وهيتبعت أول ما النت يرجع.</div>
        <div class="flex flex-wrap -m-1">
            @if ($nextUrl)
                <a href="{{ $nextUrl }}" class="m-1 min-h-[52px] px-4 flex items-center rounded-btn bg-deep text-on-deep text-base font-bold">سمّع اللي بعده</a>
            @endif
            <a href="{{ route('app.plan', $child) }}" class="m-1 min-h-[52px] px-4 flex items-center rounded-btn border border-accent text-accent text-base font-bold">رجوع للخطة</a>
            <button type="button" class="m-1 min-h-[52px] px-4 rounded-btn border border-pill-line text-base" x-on:click="again()">سمّع نفس الجزء تاني</button>
        </div>
    </div>
    </div>
</div>
@endsection
