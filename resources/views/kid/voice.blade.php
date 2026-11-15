{{-- UPDATE-08 W4 «سمّع بصوتك» for the child: only today's plan, the recording goes to the responsible adult (no score shown here) --}}
@extends('layouts.kid', ['kid' => $c])
@section('content')
@php($first = explode(' ', $c->name)[0])
@php($adultName = $adult ? explode(' ', $adult->name)[0] : '')
<div class="space-y-4">
    <h1 class="text-2xl font-bold">سمّع بصوتك</h1>
    @if (! $on)
        <div class="bg-surface rounded-2xl p-5 text-lg leading-8">التسجيل مش شغال دلوقتي. سمّع لبابا أو ماما أو المحفظ.</div>
    @elseif (! $consent)
        <div class="bg-surface rounded-2xl p-5 text-lg leading-8">محتاجين موافقة ولي أمرك الأول. قوله يفتح «تسميع» على «خُطى» ويدوس «أوافق».</div>
    @elseif (! $parts)
        <div class="bg-surface rounded-2xl p-5 text-lg leading-8">النهارده مفيش حاجة في خطتك تسمّعها. افتح <a href="{{ route('kid.mushaf') }}" class="font-bold text-green underline">المصحف</a> واسمع.</div>
    @else
        @if (count($parts) > 1)
            <div class="flex flex-wrap -m-1">
                @foreach ($parts as $pi => $p)
                    <a href="{{ route('kid.voice', ['i' => $pi]) }}" class="m-1 min-h-[48px] px-4 rounded-full flex items-center font-bold border-2 {{ $pi === $i ? 'bg-deep border-deep text-on-deep' : 'bg-surface border-line' }}">{{ $p['name'] }} {{ ar($p['from']) }}–{{ ar($p['to']) }}</a>
                @endforeach
            </div>
        @endif
        <script type="application/json" id="voice-cfg">@json($cfg)</script>
        <div class="bg-surface rounded-2xl border-2 border-line p-4 space-y-3" x-data="khotaVoice(JSON.parse(document.getElementById('voice-cfg').textContent))">
            <div class="text-xl font-bold">سورة {{ $sel['name'] }} <span class="text-muted font-normal text-lg">من آية {{ ar($sel['from']) }} لـ {{ ar($sel['to']) }}</span></div>
            <button type="button" x-show="(st === 'idle' || st === 'err') && supported()" class="w-full min-h-[72px] rounded-btn bg-green text-white text-2xl font-bold" x-on:click="start()"><x-icon d="M12 3a3 3 0 0 1 3 3v6a3 3 0 0 1-6 0V6a3 3 0 0 1 3-3zM5 11a7 7 0 0 0 14 0M12 18v3" class="w-7 h-7 inline-block align-[-5px] ml-2" />ابدأ</button>
            <div x-show="!supported()" x-cloak class="text-lg">الجهاز ده مش بيسجّل صوت.</div>
            <div x-show="st === 'rec'" x-cloak class="space-y-3">
                <div class="flex items-center"><span class="w-4 h-4 rounded-full bg-red animate-pulse ml-2"></span><span class="font-bold text-2xl" x-text="clock()"></span>
                    <div class="flex-1 h-4 bg-track rounded-full overflow-hidden mr-3" role="meter" aria-label="مستوى الصوت"><div class="h-4 bg-green rounded-full" :style="'width:' + Math.round(level * 100) + '%'"></div></div></div>
                <button type="button" class="w-full min-h-[72px] rounded-btn bg-red text-white text-2xl font-bold" x-on:click="stop()">⏹ خلصت</button>
            </div>
            <div x-show="st === 'up'" x-cloak class="text-lg">بيتبعت… <b x-text="ar(pct) + '٪'"></b></div>
            <div x-show="st === 'saved'" x-cloak class="bg-mint rounded-btn p-3 text-lg leading-8">اتحفظ على الجهاز ✓ وهيتبعت لوحده لما النت يرجع.</div>
            <div x-show="st === 'wait' || st === 'done'" x-cloak class="bg-mint rounded-btn p-4 text-xl font-bold leading-9 text-center">برافو يا {{ $first }}! 🌟<br><span class="text-lg font-normal">اتبعت لـ{{ $adultName }} — هيسمعك ويقولك درجتك.</span></div>
            <div x-show="msg" x-cloak role="alert" class="text-lg text-red" x-text="msg"></div>
        </div>
    @endif
    @if ($recent->isNotEmpty())
        <section class="bg-surface rounded-2xl p-4">
            <h2 class="font-bold text-lg mb-1">تسجيلاتك</h2>
            @foreach ($recent as $v)
                <div class="flex items-center border-t border-line first:border-0 py-2 text-[15px]">
                    <span class="flex-1">{{ collect($v->items)->map(fn ($p) => app(\App\Services\Quran\QuranRepo::class)->name($p['s']).' '.ar($p['from']).'–'.ar($p['to']))->implode(' + ') }}</span>
                    <span class="font-bold {{ $v->status === 'reviewed' ? 'text-green' : 'text-gold-ink' }}">{{ $v->status === 'reviewed' ? 'اتسمع ✓' : ($v->status === 'failed' ? 'محصلش' : 'مستني '.$adultName) }}</span>
                </div>
            @endforeach
        </section>
    @endif
</div>
@endsection
