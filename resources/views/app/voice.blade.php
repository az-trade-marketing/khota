@extends('layouts.app')
@push('head')
    @vite(['resources/js/voice.js'])
@endpush
@section('content')
{{-- UPDATE-04 W7 review screen: play the recording, words coloured on the text (tap = jump to that moment), toggle any
     verdict, add tajweed errors, set the final score freely — audited; the memory model is replayed from the correction. --}}
<script type="application/json" id="voice-review">@json($cfg)</script>
<div class="space-y-3" x-data="khotaVoiceReview(JSON.parse(document.getElementById('voice-review').textContent))">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="m-0 text-xl font-bold">التسميع الآلي</h1>
            <div class="text-sm text-muted">{{ $child->name }} · {{ collect($cfg['parts'])->map(fn ($p) => $p['name'].' '.ar($p['from']).'–'.ar($p['to']))->implode(' + ') }} · {{ \App\Support\Ar::date($v->created_at) }}</div>
        </div>
        <div class="flex flex-col items-center rounded-card px-3 py-2 min-w-[72px] text-white" :class="score() >= 9 ? 'bg-green' : (score() >= 7.5 ? 'bg-gold-ink' : 'bg-red')" role="status" aria-live="polite">
            <span class="text-[22px] font-bold leading-7" x-text="ar(score())"></span><span class="text-[11px]" x-text="grade(score())"></span>
            @if ($cfg['proposed'] !== null)<span class="text-[10px]">آلي {{ \App\Support\Ar::num($cfg['proposed']) }}</span>@endif
        </div>
    </div>

    @if ($v->status === 'needs_review')
        <div class="bg-gold-soft rounded-btn p-3 text-sm leading-6">الصوت مش واضح كفاية عشان البرنامج يدّي درجة — اسمع التسجيل وعلّم الأخطاء بنفسك، والدرجة هتتحسب لما تحفظ.</div>
    @elseif (in_array($v->status, ['queued', 'processing', 'uploading'], true))
        <div class="bg-paper rounded-btn p-3 text-sm">لسه بيتصحح… <a href="" class="font-bold underline">حدّث الصفحة</a></div>
    @elseif ($v->status === 'failed')
        <div class="bg-red-soft text-red rounded-btn p-3 text-sm">محصلش تصحيح آلي ({{ $v->error === 'quota' ? 'خلصت دقايق النهارده' : 'مشكلة في الصوت' }}). سمّع يدوي من شاشة التسميع.</div>
    @endif

    @if ($cfg['audio'])
        <audio x-ref="audio" src="{{ $cfg['audio'] }}" controls preload="metadata" class="w-full sticky top-2 z-10"></audio>
    @else
        <div class="text-xs text-muted">التسجيل اتمسح بعد مدة الحفظ — التصحيح نفسه محفوظ.</div>
    @endif

    <div class="flex flex-wrap text-xs -m-1" aria-label="دليل الألوان">
        <span class="m-1 px-2 py-1 rounded bg-surface border border-line">صح</span>
        <span class="m-1 px-2 py-1 rounded bg-red-soft">نسيها / غلط فيها</span>
        <span class="m-1 px-2 py-1 rounded bg-gold-soft">مش متأكد / تردد</span>
        <span class="m-1 px-2 py-1 text-muted">المس أي كلمة: تسمعها وتغيّر حكمها</span>
    </div>

    <div class="bg-page border border-line rounded-[22px] p-4 font-quran text-[26px] leading-[2.2]" dir="rtl">
        <template x-for="(w, k) in words" :key="k">
            <span>
                <template x-if="k === 0 || words[k - 1].pi !== w.pi"><div class="font-sans text-sm text-muted my-1" x-text="'سورة ' + cfg.parts[w.pi].name + ' ' + ar(cfg.parts[w.pi].from) + '–' + ar(cfg.parts[w.pi].to)"></div></template>
                <button type="button" class="rounded-[8px] px-1 min-h-[44px]" :class="color(w) + (sel === k ? ' ring-2 ring-gold' : '')" x-on:click="tap(k)" x-text="w.t"
                    :aria-label="w.t + ' — ' + ({ ok: 'صح', unsure: 'مش متأكد', hesitate: 'تردد', missed: 'نسيها', wrong: 'غلط فيها' })[verdict(w)]"></button><template x-if="tajOf(k).length"><sup class="font-sans text-[11px] text-red" x-text="tajOf(k).map((t) => t.n).join('،')"></sup></template>
                <template x-if="k === words.length - 1 || words[k + 1].a !== w.a || words[k + 1].pi !== w.pi"><span class="text-ornament text-[18px] mx-0.5" x-text="'۝' + ar(w.a)"></span></template>
            </span>
        </template>
    </div>

    @if ($canReview)
        <div x-show="sel >= 0" x-cloak class="bg-surface rounded-card border border-line p-3 space-y-2 sticky bottom-[76px] z-10 shadow-lg">
            <div class="text-sm"><b x-text="sel >= 0 ? words[sel].t : ''"></b> <span class="text-muted" x-show="sel >= 0 && words[sel].h" x-text="'— البرنامج سمع: ' + (sel >= 0 ? words[sel].h : '')"></span></div>
            <div class="flex flex-wrap -m-1">
                @foreach (['ok' => 'صح', 'missed' => 'نسيها', 'wrong' => 'غلط فيها', 'hesitate' => 'تردد'] as $k => $l)
                    <button type="button" class="m-1 min-h-[48px] px-4 rounded-full border-[1.5px] font-bold text-sm" :class="sel >= 0 && verdict(words[sel]) === '{{ $k }}' ? 'bg-deep border-deep text-on-deep' : 'border-pill-line'" x-on:click="set('{{ $k }}')">{{ $l }}</button>
                @endforeach
            </div>
            <div class="flex flex-wrap -m-1"><span class="m-1 text-xs text-muted self-center">تجويد:</span>
                <template x-for="t in cfg.types" :key="t.id"><button type="button" class="m-1 min-h-[44px] px-3 rounded-full border-2 text-xs font-bold" :style="'border-color:' + t.col + ';color:' + t.col" x-on:click="addTaj(t)" x-text="'+ ' + t.n"></button></template>
                <button type="button" x-show="tajOf(sel).length" class="m-1 min-h-[44px] px-3 text-xs underline" x-on:click="taj = taj.filter((t) => t.i !== sel)">امسح تجويد الكلمة دي</button>
            </div>
        </div>

        <div class="bg-surface rounded-btn px-3 py-2.5 flex items-center">
            <div class="flex-1"><div class="text-sm font-bold">الدرجة النهائية</div><div class="text-xs text-muted" x-text="adj === null ? 'محسوبة من الأخطاء' : 'معدّلة بإيدك (بتتسجل)'"></div></div>
            <button type="button" x-on:click="step(-0.25)" aria-label="أقل" class="w-12 h-12 border-[1.5px] border-accent text-accent rounded-btn text-xl font-bold">−</button>
            <span class="min-w-[60px] text-center font-bold" x-text="ar(score())"></span>
            <button type="button" x-on:click="step(0.25)" aria-label="أكتر" class="w-12 h-12 border-[1.5px] border-accent text-accent rounded-btn text-xl font-bold">+</button>
        </div>
        <button type="button" class="w-full min-h-[56px] rounded-btn bg-deep text-on-deep font-bold text-[17px] disabled:opacity-60" :disabled="busy" x-on:click="save()">احفظ المراجعة</button>
        <div x-show="saved" x-cloak role="status" class="bg-mint text-accent rounded-btn p-3 text-sm">اتحفظت المراجعة ✓ — الخريطة والثبات اتحسبوا تاني من الدرجة المصححة.
            <a href="{{ route('app.plan', $child) }}" class="font-bold underline mr-1">رجوع للخطة</a></div>
        <div x-show="msg" x-cloak role="alert" class="bg-red-soft text-red rounded-btn p-3 text-sm" x-text="msg"></div>
    @endif
    <div class="text-xs text-muted leading-5">التصحيح الآلي بيقارن الكلمات بس (الحفظ والتردد) — التجويد بيعلّمه المحفظ أو ولي الأمر. التسجيل بيتمسح بعد مدة الحفظ والتصحيح بيفضل.</div>
</div>
@endsection
