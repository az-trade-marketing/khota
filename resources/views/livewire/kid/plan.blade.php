{{-- UPDATE-01 W12: the child's plan = the same 3-step checklist, with pictures and bigger text --}}
@php($blocks = [
    ['new', 'احفظ الجديد', 'new', 'seed'],
    ['near', 'راجع اللي حفظته قريب', 'near_review', 'water'],
    ['far', 'راجع القديم', 'far_review', 'tree'],
])
@php($applicable = collect($blocks)->filter(fn ($b) => $b[0] === 'new' ? (bool) $plan['new'] : count($plan[$b[0]]) > 0))
@php($doneN = $applicable->filter(fn ($b) => $doneKinds[$b[2]] ?? false)->count())
{{-- UPDATE-06 W3: the child ticks his steps LOCALLY (instant, offline) — the outbox uploads them --}}
<div class="space-y-4" x-data="khotaPlanMarks(@js(['child' => $c->id, 'day' => today()->toDateString(), 'kinds' => $applicable->pluck(2)->values(), 'done' => (object) $doneKinds, 'mins' => (object) [], 'pend' => (object) $pendKinds, 'confirm' => $confirm]))" wire:ignore.self>
    <h1 class="text-2xl font-bold">خطتي النهارده</h1>
    @if ($applicable->isEmpty())
        <div class="bg-surface rounded-2xl p-5 text-lg leading-8">النهارده مفيش حاجة في خطتك. افتح <a href="{{ route('kid.mushaf') }}" class="font-bold text-green underline">المصحف</a> واسمع سورة بتحبها.</div>
    @else
        <div class="bg-surface rounded-2xl p-4 text-xl font-bold flex items-center">
            <span x-text="doneN() === cfg.kinds.length ? 'برافو! خلصت خطة النهارده' : 'خلصت ' + window.khotaDigits(doneN()) + ' من ' + window.khotaDigits(cfg.kinds.length)">{{ $doneN === $applicable->count() ? 'برافو! خلصت خطة النهارده' : 'خلصت '.ar($doneN).' من '.ar($applicable->count()) }}</span>
        </div>
    @endif
    @foreach ($blocks as $bi => [$k, $label, $kind, $pic])
        @php($items = $k === 'new' ? ($plan['new'] ? [$plan['new']] : []) : $plan[$k])
        @php($isDone = $doneKinds[$kind] ?? false)
        @if ($items)
        <div class="rounded-2xl p-4 space-y-3 border-2" :class="isDone('{{ $kind }}') ? 'bg-mint border-green' : 'bg-surface border-line'">
            <div class="flex items-center">
                <svg width="56" height="56" viewBox="0 0 56 56" class="ml-3 shrink-0" aria-hidden="true">
                    <circle cx="28" cy="28" r="27" fill="rgb(var(--c-mint))"/>
                    @if ($pic === 'seed')
                        <path d="M28 44V28" stroke="#1E6B47" stroke-width="3" stroke-linecap="round"/><path d="M28 30c-8 0-12-5-12-11 7 0 12 4 12 11zM28 27c0-7 5-11 12-11 0 6-4 11-12 11z" fill="#2E8B57"/><path d="M18 44h20" stroke="#8A5A0B" stroke-width="3" stroke-linecap="round"/>
                    @elseif ($pic === 'water')
                        <path d="M14 30h18l6-8M32 30v8H16l-2-8" fill="none" stroke="#2C5E8A" stroke-width="3" stroke-linejoin="round"/><path d="M42 30c0 3-2 5-2 5s-2-2-2-5 2-5 2-5 2 2 2 5z" fill="#4A90C2"/>
                    @else
                        <path d="M28 46V30" stroke="#8A5A0B" stroke-width="4" stroke-linecap="round"/><circle cx="28" cy="22" r="12" fill="#1E6B47"/><circle cx="20" cy="26" r="7" fill="#2E8B57"/><circle cx="36" cy="26" r="7" fill="#2E8B57"/>
                    @endif
                </svg>
                <div class="flex-1">
                    <div class="text-sm text-muted">{{ ar($bi + 1) }}</div>
                    <div class="text-xl font-bold">{{ $label }}</div>
                </div>
                <span x-show="isDone('{{ $kind }}')" @if (! $isDone) x-cloak @endif class="w-12 h-12 rounded-full bg-green text-white text-2xl flex items-center justify-center" aria-label="خلصت">✓</span>
            </div>
            @foreach ($items as $it)
                <div class="flex items-center bg-paper rounded-tile p-3">
                    <a href="{{ route('kid.mushaf', ['surah' => $it['surah']]) }}" class="flex-1 text-lg font-bold min-h-[48px] flex flex-col justify-center">سورة {{ $it['name'] }} <span class="text-base text-muted font-normal">من آية {{ ar($it['from']) }} لـ {{ ar($it['to']) }}</span></a>
                    @if (\App\Services\Audio\Audio::available())
                        <button type="button" class="min-h-[56px] px-5 rounded-btn bg-green text-white text-lg font-bold" x-on:click="$dispatch('khota-play', { surah: {{ $it['surah'] }}, from: {{ $it['from'] }}, to: {{ $it['to'] }}, preset: { each: {{ $k === 'new' ? 5 : 1 }}, pause: {{ $k === 'new' ? 1 : 0 }} } })">▶ اسمع</button>
                    @endif
                </div>
            @endforeach
            {{-- UPDATE-05 W1: the child marks it himself — never by time --}}
            <div x-data="{ ask: false }" x-show="!isDone('{{ $kind }}')" @if ($isDone) x-cloak @endif>
                <button type="button" x-show="!ask" class="w-full min-h-[60px] rounded-btn bg-deep text-on-deep text-xl font-bold" x-on:click="ask = true">خلصتها ✓</button>
                <div x-show="ask" x-cloak class="flex items-center">
                    <span class="flex-1 text-lg font-bold">حفظت فعلًا؟</span>
                    <button type="button" class="min-h-[56px] px-5 rounded-btn bg-green text-white text-lg font-bold" x-on:click="mark('{{ $kind }}'); ask = false">أيوه ✓</button>
                    <button type="button" class="min-h-[56px] px-4 mr-2 rounded-btn border border-pill-line text-lg" x-on:click="ask = false">لسه</button>
                </div>
            </div>
            @php($isPend = $pendKinds[$kind] ?? false)
            <div x-show="isDone('{{ $kind }}') && (cfg.pend['{{ $kind }}'] || (cfg.confirm && local['{{ $kind }}']))" @if (! $isPend) x-cloak @endif class="text-[15px] text-gold-ink font-bold"><x-icon d="M12 7v5l3 2M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z" class="w-5 h-5 inline-block align-[-4px] ml-1" />مستني {{ $adult ? explode(' ', $adult->name)[0] : 'الكبار' }} يأكّدها</div>
            <button type="button" x-show="isDone('{{ $kind }}')" @if (! $isDone) x-cloak @endif class="text-sm text-muted underline min-h-[44px]" x-on:click="unmark('{{ $kind }}')">رجّع</button>
        </div>
        @endif
    @endforeach
</div>
