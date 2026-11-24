{{-- UPDATE-09 W2 the guided session (boards V2Listen · V2Tasmee · V2Result): ١ اسمع · ٢ احفظ · ٣ سمّع → النتيجة, always ON the
     Mushaf page. Review = اسمع · سمّع. One primary button per step. Offline: the save goes through the outbox (offline_uuid). --}}
@extends(! empty($kidMode) ? 'layouts.kid' : 'layouts.app', ['focus' => true])
@section('content')
<div x-data="khotaSession(@js($cfg))" :data-v2-screen="step" data-v2-screen="listen" class="flex flex-col space-y-3 min-h-[calc(100vh-24px)]">
    {{-- top bar: close · title · المصحف · ؟ --}}
    <div class="flex items-center space-x-2 space-x-reverse" x-show="step !== 'result'">
        <a href="{{ $cfg['todayUrl'] }}" class="w-[52px] h-[52px] rounded-[18px] bg-surface flex items-center justify-center flex-shrink-0" aria-label="اقفل">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg></a>
        <div class="flex-1 min-w-0 mr-1">
            <div class="text-[20px] font-bold truncate">{{ $title }}</div>
            <div class="text-[14px] text-muted truncate">{{ $name }} · آية {{ ar($cfg['from']) }}{{ $cfg['to'] > $cfg['from'] ? ' – '.ar($cfg['to']) : '' }}</div>
        </div>
        <a href="{{ $cfg['mushafUrl'] }}" class="h-[52px] min-w-[52px] px-3 rounded-[18px] bg-surface flex items-center justify-center space-x-2 space-x-reverse font-bold text-[15px] flex-shrink-0" data-open-mushaf aria-label="افتح المصحف">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><path d="M3 5h7a2 2 0 0 1 2 2v13a2 2 0 0 0-2-2H3zM21 5h-7a2 2 0 0 0-2 2v13a2 2 0 0 1 2-2h7z"/></svg><span class="hidden min-[400px]:inline">المصحف</span></a>
        <button type="button" class="w-[52px] h-[52px] rounded-[18px] bg-surface flex items-center justify-center flex-shrink-0" aria-label="مساعدة" x-on:click="$dispatch('khota-v2-help', step)">
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M9.5 9a2.5 2.5 0 1 1 3.5 2.3c-.7.4-1 1-1 1.7M12 17h.01"/></svg></button>
    </div>

    {{-- step bar --}}
    <ol class="flex items-center" x-show="step !== 'result'" aria-label="الخطوات">
        <template x-for="(s, i) in steps" :key="s">
            <li class="flex items-center" :class="i < steps.length - 1 ? 'flex-1' : ''">
                <span class="w-10 h-10 rounded-full flex items-center justify-center font-bold flex-shrink-0"
                      :class="idx(s) < idx(step) ? 'bg-green text-white' : (s === step ? 'bg-gold text-on-gold' : 'bg-line text-muted')" :aria-current="s === step ? 'step' : null">
                    <span x-show="idx(s) >= idx(step)" x-text="khotaDigits(i + 1)"></span>
                    <svg x-show="idx(s) < idx(step)" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg>
                </span>
                <span class="mx-2 text-[16px]" :class="s === step ? 'font-bold' : 'text-muted'" x-text="labels[s]"></span>
                <span x-show="i < steps.length - 1" class="flex-1 h-[3px] rounded-full ml-2" :class="idx(s) < idx(step) ? 'bg-green' : 'bg-line'"></span>
            </li>
        </template>
    </ol>

    {{-- what to do now --}}
    <div x-show="step === 'listen'"><h1 class="text-[20px] font-bold">اسمع الآيات وبص في المصحف</h1></div>
    <div x-show="step === 'memorise'" x-cloak><h1 class="text-[20px] font-bold">جرّب تقول من غير ما تبص</h1><p class="text-[15px] text-muted">خبّي الكلام، ولو نسيت المس الكلمة تظهر.</p></div>
    <div x-show="step === 'recite'" x-cloak>
        @if (! empty($kidMode))
            <h1 class="text-[20px] font-bold">سمّع لنفسك وإنت باصص في المصحف</h1>
            <p class="text-[15px] text-muted">لو غلطت في كلمة المسها. ولما تخلّص دوس «خلّصت» — بابا أو ماما هيأكّدوا.</p>
        @elseif ($cfg['teach'])
            <h1 class="text-[20px] font-bold">{{ $self ? 'سمّع لنفسك وإنت متابع' : $first.' يسمّع وإنت متابع' }}</h1>
            <p class="text-[15px] text-muted">لو غلط في كلمة، <b class="text-red">المسها</b>. بس كده.</p>
        @else
            <h1 class="text-[20px] font-bold">{{ $first }} يسمّع للمحفظ</h1>
            <p class="text-[15px] text-muted">سمّعه دلوقتي للتدريب — والمحفظ هيسمّعه في الحلقة.</p>
        @endif
    </div>

    {{-- the Mushaf page(s) --}}
    <div x-show="step !== 'result'" class="flex flex-col space-y-2" :class="{ 'v2-hiding': step === 'memorise' && hide, 'v2-marking': step === 'recite' }"
         x-on:click="tapText($event)">
        @foreach ($pages as $pg)
            @include('v2.partials.page', ['pg' => $pg])
        @endforeach
    </div>

    <div class="flex-1"></div>

    {{-- step controls --}}
    <div x-show="step === 'listen'" class="flex flex-col space-y-3 sticky bottom-0 pb-3 bg-paper pt-2">
        <div class="bg-surface rounded-[24px] p-3 flex items-center space-x-3 space-x-reverse">
            <div class="flex-1">
                <div class="text-[16px] font-bold mb-2">يتكرر كام مرة؟</div>
                <div class="flex space-x-2 space-x-reverse">
                    <template x-for="n in [1, 3, 7]" :key="n">
                        <button type="button" class="flex-1 h-12 rounded-[16px] font-bold text-[16px] border-2" :class="rep === n ? 'border-accent bg-mint text-accent' : 'border-line bg-surface'"
                                x-on:click="setRep(n)" x-text="n === 1 ? 'مرة' : khotaDigits(n) + ' مرات'" :aria-pressed="rep === n"></button>
                    </template>
                </div>
            </div>
            <button type="button" class="w-[72px] h-[72px] rounded-full bg-deep text-on-deep flex items-center justify-center flex-shrink-0" x-on:click="play()" :aria-label="playing() ? 'إيقاف' : 'شغّل'" data-play>
                <svg x-show="!playing()" width="34" height="34" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
                <svg x-show="playing()" width="30" height="30" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 5h4v14H7zM13 5h4v14h-4z"/></svg>
            </button>
        </div>
        <p x-show="$store.player.failed" x-cloak class="text-[14px] text-red" x-text="$store.player.err || 'التلاوة مش متاحة دلوقتي — اقرا من المصحف وكمّل.'"></p>
        <button type="button" :data-primary="step === 'listen' ? '' : false" class="h-[64px] rounded-[22px] bg-gold text-on-gold text-[22px] font-bold flex items-center justify-center" x-on:click="next()">
            {{ $review ? 'سمعت — التالي' : 'سمعت كفاية — التالي' }}<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="mr-2"><path d="M15 6l-6 6 6 6"/></svg></button>
    </div>

    <div x-show="step === 'memorise'" x-cloak class="flex flex-col space-y-3 sticky bottom-0 pb-3 bg-paper pt-2">
        <button type="button" role="switch" :aria-checked="hide" x-on:click="hide = !hide; peek = {}" class="bg-surface rounded-[24px] p-4 flex items-center space-x-3 space-x-reverse text-right min-h-[72px]" data-hide-toggle>
            <span class="flex-1"><span class="block text-[19px] font-bold">خبّي الكلام</span><span class="block text-[14px] text-muted">المس أي كلمة تظهر</span></span>
            <span class="w-16 h-9 rounded-full relative flex-shrink-0" :class="hide ? 'bg-green' : 'bg-line'"><span class="absolute top-1 w-7 h-7 rounded-full bg-white" :class="hide ? 'left-1' : 'right-1'"></span></span>
        </button>
        <button type="button" :data-primary="step === 'memorise' ? '' : false" class="h-[64px] rounded-[22px] bg-gold text-on-gold text-[22px] font-bold" x-on:click="next()">حفظت — التالي</button>
    </div>

    <div x-show="step === 'recite'" x-cloak class="flex flex-col space-y-3 sticky bottom-0 pb-3 bg-paper pt-2">
        <div x-show="cfg.teacherMode && marks.length" class="bg-surface rounded-[20px] p-1 flex flex-wrap" aria-label="نوع آخر غلطة">
            <template x-for="t in cfg.types" :key="t.id">
                <button type="button" class="m-1 min-h-[44px] px-3 rounded-full text-[14px] font-bold border-2" :style="'border-color:' + t.col" :class="marks.length && marks[marks.length - 1].t === t.id ? 'bg-err-soft' : ''" x-on:click="marks[marks.length - 1].t = t.id" x-text="t.n"></button>
            </template>
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div class="bg-surface rounded-[22px] p-3 flex items-center space-x-3 space-x-reverse" aria-live="polite">
                <span class="text-[34px] font-bold text-red" x-text="khotaDigits(marks.length)"></span>
                <span class="text-[15px] text-muted leading-6">غلطة<br>لحد دلوقتي</span>
                <span x-show="cfg.teacherMode" class="mr-auto text-[18px] font-bold" x-text="khotaDigits(auto())"></span>
            </div>
            <button type="button" class="bg-surface rounded-[22px] p-3 flex items-center space-x-3 space-x-reverse text-right disabled:opacity-40" :disabled="!marks.length" x-on:click="undo()" data-undo>
                <span class="w-10 h-10 rounded-[14px] bg-paper flex items-center justify-center flex-shrink-0"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4v6h6M20 12A8 8 0 0 0 5.6 7.2L4 10"/></svg></span>
                <span class="text-[16px] font-bold leading-6">شيل آخر علامة</span>
            </button>
        </div>
        <button type="button" :data-primary="step === 'recite' ? '' : false" class="h-[64px] rounded-[22px] bg-deep text-on-deep text-[22px] font-bold" x-on:click="finish()">{{ ! empty($kidMode) ? 'خلّصت' : 'خلّص التسميع' }}</button>
        @if (config('asr.enabled') && (! empty($kidMode) || $cfg['self']))
            {{-- a learner alone / a child account: the existing «سمّع بصوتك» (recording + automatic evaluation, reviewed by an adult) --}}
            <a href="{{ ! empty($kidMode) ? route('kid.voice') : route('app.tasmee', [$child, 'items' => $cfg['surah'].':'.$cfg['from'].'-'.$cfg['to'].':'.$cfg['kind']]) }}" class="text-center text-accent font-bold min-h-[48px] flex items-center justify-center" data-voice-alt>🎙 أو سمّع بصوتك</a>
        @endif
    </div>

    {{-- result (board V2Result) --}}
    <div x-show="step === 'result'" x-cloak class="flex flex-col space-y-4 items-stretch">
        <div class="flex justify-end"><a href="{{ $cfg['todayUrl'] }}" class="w-[52px] h-[52px] rounded-[18px] bg-surface flex items-center justify-center" aria-label="اقفل"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg></a></div>
        <div class="flex flex-col items-center text-center">
            <span class="w-24 h-24 rounded-full bg-gold text-deep flex items-center justify-center"><svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg></span>
            <h1 class="text-[30px] font-bold mt-4">{{ $self ? 'برافو عليك!' : 'برافو يا '.$first.'!' }}</h1>
            <p class="text-[16px] text-muted mt-1">سمّع سورة {{ $name }} من {{ ar($cfg['from']) }} لـ {{ ar($cfg['to']) }} · <span x-text="marksText()"></span></p>
        </div>
        @if ($cfg['teach'])
            <div class="bg-surface rounded-[26px] p-4">
                <h2 class="text-[19px] font-bold text-center mb-3">إيه رأيك في حفظه؟</h2>
                <div class="grid grid-cols-3 gap-2" role="radiogroup">
                    <template x-for="r in [['excellent', '🌟', 'ممتاز'], ['good', '👍', 'كويس'], ['again', '🔁', 'يعيده بكرة']]" :key="r[0]">
                        <button type="button" role="radio" :aria-checked="rating === r[0]" x-on:click="rating = r[0]; adj = null" :data-rating="r[0]"
                                class="min-h-[100px] rounded-[20px] border-2 flex flex-col items-center justify-center space-y-1" :class="rating === r[0] ? 'border-accent bg-mint' : 'border-line bg-surface'">
                            <span class="text-[34px]" x-text="r[1]" aria-hidden="true"></span><span class="text-[17px] font-bold" x-text="r[2]"></span></button>
                    </template>
                </div>
                <p class="text-[14px] text-muted text-center mt-3 leading-6" x-text="hint()"></p>
                <div x-show="cfg.teacherMode" class="mt-3 flex items-center justify-center space-x-3 space-x-reverse" aria-label="الدرجة">
                    <button type="button" class="w-12 h-12 rounded-full border-2 border-deep text-[22px] font-bold" x-on:click="step25(-1)" aria-label="أقل">−</button>
                    <span class="text-[26px] font-bold min-w-[80px] text-center" x-text="khotaDigits(finalScore())"></span>
                    <button type="button" class="w-12 h-12 rounded-full bg-deep text-on-deep text-[22px] font-bold" x-on:click="step25(1)" aria-label="أكتر">+</button>
                    <span class="text-[13px] text-muted" x-show="adj !== null">آلي <span x-text="khotaDigits(auto())"></span></span>
                </div>
            </div>
        @endif
        <div class="bg-gold-soft rounded-[22px] p-4 flex items-start space-x-3 space-x-reverse">
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="text-gold-ink flex-shrink-0 mt-1" aria-hidden="true"><path d="M4 6a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v13a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2zM4 10h16M8 2v4M16 2v4"/></svg>
            <div><div class="text-[15px] font-bold text-gold-ink">بكرة إن شاء الله</div><div class="text-[18px] font-bold" x-text="rating === 'again' ? cfg.tomorrowAgain : cfg.tomorrowNext"></div></div>
        </div>
        <p x-show="msg" x-cloak class="text-center text-[15px] font-bold" :class="err ? 'text-red' : 'text-accent'" x-text="msg" role="status"></p>
        <div class="flex-1"></div>
        <button type="button" :data-primary="step === 'result' && !saved ? '' : false" x-show="!saved" class="h-[64px] rounded-[22px] bg-deep text-on-deep text-[22px] font-bold disabled:opacity-60" :disabled="busy" x-on:click="save()">تمام، احفظ</button>
        <a x-show="saved" x-cloak href="{{ $cfg['todayUrl'] }}" class="h-[64px] rounded-[22px] bg-deep text-on-deep text-[22px] font-bold flex items-center justify-center">رجوع للنهارده</a>
    </div>
</div>
@include('v2.partials.help')
@endsection
