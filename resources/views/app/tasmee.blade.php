@extends('layouts.app')
@push('head')
    @vite(['resources/js/tasmee.js'])
@endpush
@section('content')
<script type="application/json" id="tasmee-cfg">@json($cfg)</script>
<div class="space-y-3.5" x-data="khotaTasmee(JSON.parse(document.getElementById('tasmee-cfg').textContent))">
    <div class="flex justify-between items-center">
        <div class="flex flex-col">
            <h1 class="m-0 text-xl font-bold">تسميع: سورة {{ $name }}</h1>
            <span class="text-sm text-muted">{{ $child->name }} · آية {{ ar($from) }}{{ $from !== $to ? '–'.ar($to) : '' }}</span>
        </div>
        <x-help screen="tasmee" class="ml-2 mr-auto" />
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
        <div class="flex-1 text-base"><b>سورة {{ $name }}</b> · آية {{ ar($from) }}{{ $from !== $to ? '–'.ar($to) : '' }} · <span x-text="kinds[kind]"></span></div>
        <button type="button" x-show="!saved" class="min-h-[48px] px-4 rounded-btn border border-accent text-accent text-sm font-bold" x-on:click="st = 2">غيّر</button>
    </div>

    @if ($recordingUrl)
        <div class="bg-surface rounded-btn p-2.5 space-y-1 sticky top-[84px] z-10 border border-gold">
            <div class="text-sm font-bold">تسجيل من البيت — اسمع واضغط الأخطاء زي العادة</div>
            <audio src="{{ $recordingUrl }}" controls preload="metadata" class="w-full"></audio>
        </div>
    @endif

    <div x-show="st === 2" x-cloak class="space-y-3">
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
    <div class="text-sm font-bold">نوع التسميع</div>
    <div class="flex flex-wrap -m-[3px]">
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
    {{-- ayat --}}
    <div class="bg-surface rounded-card p-2 space-y-1.5">
        <template x-for="(b, i) in cfg.blocks" :key="i">
            <div role="button" tabindex="0" class="text-right rounded-tile px-3 py-2 flex flex-col text-ink select-none"
                 :class="sel === i ? 'bg-gold-soft shadow-[inset_0_0_0_2px_#E3A53A]' : (errsOf(i).length ? 'bg-err-soft' : 'bg-surface')"
                 x-data="{ t: null, lp: false, rv: {{ ! empty($selfMode) ? 'false' : 'true' }} }"
                 x-on:pointerdown="lp = false; t = setTimeout(() => { lp = true; longPress(i) }, 450)"
                 x-on:pointerup="clearTimeout(t)" x-on:pointerleave="clearTimeout(t)" x-on:contextmenu.prevent
                 x-on:click="if (!lp && expanded !== i) pick(i)" x-on:keydown.enter="pick(i)">
                @if (! empty($selfMode))<button type="button" x-show="!rv" x-on:click.stop="rv = true" class="self-start min-h-[40px] px-3 mb-1 rounded-full bg-mint text-accent text-xs font-bold font-sans">اظهر الآية</button>@endif
                <span x-show="b.part" class="text-[11px] text-gold-ink font-sans font-bold" x-text="'آية ' + ar(b.a) + ' — جزء ' + ar(b.part) + ' من ' + ar(b.parts) + ' (كلمة ' + ar(b.wf) + '–' + ar(b.wt) + ')'"></span>
                <template x-if="expanded !== i">
                    <span class="font-quran text-[24px] leading-[1.9]" :class="rv ? '' : 'khota-blur'"><span x-text="b.t"></span> <span class="text-[15px] text-ornament" x-text="'﴿' + ar(b.a) + '﴾'"></span></span>
                </template>
                <template x-if="expanded === i">
                    <span class="font-quran text-[22px] leading-[2] flex flex-wrap -m-0.5">
                        <template x-for="(w, k) in b.w" :key="k">
                            <button type="button" class="m-0.5 px-1 rounded border" x-on:click.stop="pickWord(i, k)"
                                    :class="(word === k && sel === i ? 'border-gold bg-gold-soft' : 'border-line') + (wordHas(i, k) ? ' underline decoration-2' : '')"
                                    :style="wordHas(i, k) ? 'text-decoration-color:' + wordHas(i, k).col : ''" x-text="w"></button>
                        </template>
                    </span>
                </template>
                <span class="flex flex-wrap -m-0.5 mt-0.5" x-show="errsOf(i).length">
                    <template x-for="(e, k) in errsOf(i)" :key="k">
                        <span class="m-0.5 text-xs font-bold text-white rounded-full px-2 py-0.5 font-sans" :style="'background:' + e.col" x-text="e.n + (e.w && !b.part ? ' · كلمة ' + ar(e.w) : '')"></span>
                    </template>
                </span>
            </div>
        </template>
    </div>

    {{-- error buttons (icon + word) --}}
    <div class="grid grid-cols-3 gap-1.5 sticky bottom-[76px] z-10 bg-page/90 -mx-1 p-1 rounded-btn">
        <template x-for="t in cfg.types" :key="t.id">
            <button type="button" class="min-h-[52px] rounded-btn text-white text-[15px] font-bold flex flex-col items-center justify-center shadow leading-5" :style="'background:' + t.col" x-on:click="add(t)">
                <span><span aria-hidden="true" class="ml-1" x-text="icon(t.n)"></span><span x-text="t.n"></span></span><span class="text-xs opacity-90" x-text="'−' + ar(t.c)"></span>
            </button>
        </template>
    </div>
    <div class="flex">
        <button type="button" x-on:click="undo()" :disabled="!errs.length" class="min-h-[52px] flex-1 border-[1.5px] border-accent bg-transparent text-accent rounded-btn text-base font-bold disabled:opacity-50">↶ تراجع</button>
        <button type="button" x-on:click="st = 4" class="min-h-[52px] flex-[2] mr-2 bg-deep text-on-deep rounded-btn text-base font-bold">خلص — شوف النتيجة</button>
    </div>
    </div>

    <div x-show="st === 4" x-cloak class="space-y-3">
    <div class="bg-surface rounded-card p-4 flex flex-col items-center" role="status" aria-live="polite">
        <span class="text-sm text-muted">الدرجة</span>
        <span class="text-[48px] font-bold leading-[56px]" :style="'color:' + badge()" x-text="ar(score())"></span>
        <span class="text-xl font-bold" x-text="grade(score())"></span>
        <span class="text-sm text-muted" x-text="errs.length ? ar(errs.length) + ' غلطة' : 'من غير ولا غلطة'"></span>
        <span class="text-xs text-muted" x-show="adj !== 0" x-cloak x-text="'آلي ' + ar(auto())"></span>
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
