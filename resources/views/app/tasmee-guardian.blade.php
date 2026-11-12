@extends('layouts.app')
@section('content')
{{-- UPDATE-04-ADD2: «سمّع» for a guardian who is not the child's teacher — record it, the program evaluates, the teacher reviews --}}
@php($first = explode(' ', $child->name)[0])
<div class="space-y-3.5" x-data="{ hideTxt: true }">
    <h1 class="m-0 text-xl font-bold">تسميع {{ $first }}</h1>
    <a href="{{ route('app.tasmeeat', $child) }}" class="min-h-[44px] px-3 flex items-center text-sm font-bold text-accent underline">تسميعاتي السابقة</a>
    <div class="bg-mint rounded-card p-4 text-[15px] leading-7">
        @if ($voice)
            التصحيح بالأخطاء بيعمله المحفظ. إنت تقدر <b>تسجّل تسميع {{ $first }} بصوته</b>، والبرنامج يصححه لوحده، والمحفظ يراجع الدرجة.
        @else
            التسميع بيسجّله المحفظ أو ولي الأمر. تقدر تشوف نتايج {{ $first }} في «التقييم» والخريطة.
        @endif
    </div>

    @if (count($queue) > 0)
        <form class="bg-surface rounded-btn p-3 space-y-1" x-data="{ n: {{ count($parts) }} }"
              x-on:submit.prevent="const v = [...$el.querySelectorAll('input[name=pick]:checked')].map((i) => i.value); if (v.length) window.location = '{{ route('app.tasmee', $child) }}?items=' + v.join(',')">
            <div class="text-sm font-bold">هيسمّع إيه من خطة النهارده؟</div>
            @php($cur = collect($parts)->map(fn ($p) => $p['s'].':'.$p['from'].'-'.$p['to'])->all())
            @foreach ($queue as $q)
                <label class="flex items-center min-h-[48px] px-1 rounded-btn cursor-pointer">
                    <input type="checkbox" name="pick" value="{{ $q['surah'].':'.$q['from'].'-'.$q['to'].':'.$q['kind'] }}" class="w-5 h-5 ml-3 accent-[#1E6B47]" @checked(in_array($q['surah'].':'.$q['from'].'-'.$q['to'], $cur, true)) x-on:change="n += $event.target.checked ? 1 : -1">
                    <span class="flex-1 text-[15px]"><b>{{ $q['name'] }}</b> {{ ar($q['from']) }}{{ $q['from'] !== $q['to'] ? '–'.ar($q['to']) : '' }}</span>
                    <span class="text-xs text-muted">{{ \App\Models\Recitation::KINDS[$q['kind']] ?? '' }}</span>
                </label>
            @endforeach
            <button class="w-full min-h-[48px] rounded-btn border border-accent text-accent font-bold" :disabled="n < 1">اختار</button>
        </form>
    @endif

    @if ($voice)
        <script type="application/json" id="voice-cfg">@json($voice)</script>
        <div class="bg-surface rounded-card border border-line p-4 space-y-3" x-data="khotaVoice(JSON.parse(document.getElementById('voice-cfg').textContent))">
            <div class="font-bold text-[17px]">🎙 سمّع بصوتك — {{ collect($parts)->map(fn ($p) => $p['name'].' '.ar($p['from']).'–'.ar($p['to']))->implode(' + ') }}</div>
            @if (! $voice['consent'])
                <div class="bg-gold-soft rounded-btn p-3 text-sm leading-6">
                    الصوت بيتصحح على سيرفر «خُطا» بس (مش بيتبعت لأي جهة)، وبيتمسح بعد ٣٠ يوم، ويفضل التصحيح بس.
                    @if ($voice['guardian'])
                        <form method="POST" action="{{ $voice['consentUrl'] }}" class="mt-2">@csrf<input type="hidden" name="on" value="1">
                            <button class="min-h-[48px] px-4 rounded-btn bg-deep text-on-deep font-bold">أوافق على تسجيل صوت {{ $first }}</button></form>
                    @endif
                </div>
            @else
                <button type="button" x-show="(st === 'idle' || st === 'err') && supported()" class="w-full min-h-[60px] rounded-btn bg-deep text-on-deep text-[18px] font-bold" x-on:click="start()">🎙 ابدأ</button>
                <div x-show="st === 'rec'" x-cloak class="space-y-2">
                    <div class="flex items-center"><span class="w-3 h-3 rounded-full bg-red animate-pulse ml-2"></span><span class="font-bold text-[20px]" x-text="clock()"></span>
                        <div class="flex-1 h-3 bg-track rounded-full overflow-hidden mr-3" role="meter" aria-label="مستوى الصوت"><div class="h-3 bg-green rounded-full" :style="'width:' + Math.round(level * 100) + '%'"></div></div></div>
                    <button type="button" class="w-full min-h-[60px] rounded-btn bg-red text-white text-[18px] font-bold" x-on:click="stop()">⏹ خلصت</button>
                </div>
                <div x-show="st === 'saved'" x-cloak class="bg-mint rounded-btn p-3 text-sm leading-6"><b>اتحفظ التسجيل على الموبايل ✓</b> — <span x-show="!wifi">مفيش نت دلوقتي، وهيترفع لوحده أول ما النت يرجع، وبعدين يتصحح وتوصلك النتيجة.</span><span x-show="wifi">«توفير البيانات» شغال وإنت على باقة الموبايل — هيترفع لوحده أول ما تتصل بـ Wi-Fi.</span>
                    <button type="button" x-show="wifi" class="block mt-1 min-h-[44px] font-bold text-accent underline" x-on:click="sendNow()">ارفعه دلوقتي على الباقة</button></div>
                    <div x-show="st === 'up'" x-cloak class="text-sm">بيترفع… <b x-text="ar(pct) + '٪'"></b></div>
                <div x-show="st === 'wait'" x-cloak class="text-sm leading-6" x-data="{ t: 0 }" x-init="setInterval(() => t++, 1000)"><b>بيتحلل…</b> <span x-text="(t, left() > 0 ? 'حوالي ' + ar(left()) + ' ثانية' : 'خلاص قرّب')"></span><span x-show="ahead > 0" x-text="' · قبلك ' + ar(ahead)"></span>
                        <div class="h-2 bg-track rounded-full overflow-hidden mt-1"><div class="h-2 bg-green rounded-full transition-all" :style="(t, 'width:' + Math.min(95, Math.round((1 - left() / Math.max(1, eta)) * 100)) + '%')"></div></div>
                        <div class="text-xs text-muted mt-1">النتيجة هتفتح لوحدها. لو قفلت، هيوصلك تنبيه «نتيجة التسميع جاهزة»، وتلاقيها في «تسميعاتي السابقة».</div></div>
                <a x-show="st === 'done'" x-cloak :href="url" class="flex min-h-[56px] items-center justify-center rounded-btn bg-gold text-on-gold font-bold">التصحيح جاهز — شوفه</a>
                <div x-show="msg" x-cloak role="alert" class="text-sm text-red" x-text="msg"></div>
            @endif
        </div>
    @elseif (! $parts)
        <div class="bg-surface rounded-card p-4 text-sm text-muted">مفيش حاجة في خطة النهارده — افتح المصحف واسمعوا مع بعض.</div>
    @endif

    <div class="grid grid-cols-2 gap-2">
        @if ($canHome)<a href="{{ route('app.record', $child) }}" class="min-h-[52px] flex items-center justify-center rounded-btn border border-pill-line font-bold text-sm">ارفع تسجيل من البيت</a>@endif
        <a href="{{ route('app.mushaf', $child) }}" class="min-h-[52px] flex items-center justify-center rounded-btn border border-pill-line font-bold text-sm">افتح المصحف</a>
    </div>
</div>
@endsection
