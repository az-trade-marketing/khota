{{-- UPDATE-09 W1: a teacher with many learners — the same «النهارده» as small hero rows (name, today's part, «ابدأ»), searchable,
     sub-group chips. --}}
@extends('layouts.app')
@section('content')
<div data-v2-screen="today" class="flex flex-col space-y-2.5" x-data="{ q: '', g: '' }">
    <h1 class="text-[24px] font-bold">النهارده</h1>
    <input type="search" x-model="q" placeholder="دوّر على اسم…" aria-label="دوّر على اسم" class="h-[52px] rounded-[18px] border border-line bg-surface px-4 text-[17px]">
    @if ($labels->count() > 1)
        <div class="flex overflow-x-auto space-x-2 space-x-reverse pb-1" role="group" aria-label="المجموعات">
            <button type="button" x-on:click="g = ''" :class="g === '' ? 'bg-deep text-on-deep' : 'bg-surface border border-pill-line'" class="flex-shrink-0 h-12 px-4 rounded-full font-bold">الكل</button>
            @foreach ($labels as $l)
                <button type="button" x-on:click="g = @js($l)" :class="g === @js($l) ? 'bg-deep text-on-deep' : 'bg-surface border border-pill-line'" class="flex-shrink-0 h-12 px-4 rounded-full font-bold">{{ $l }}</button>
            @endforeach
        </div>
    @endif
    <div class="flex flex-col space-y-2" role="list">
        @foreach ($rows as $row)
            @php($c = $row['card'])
            @php($k = $c['child'])
            <div role="listitem" data-hero-row x-show="(!q || khotaNorm(@js($k->name)).includes(khotaNorm(q))) && (!g || @js($row['groups']).includes(g))"
                 class="bg-surface rounded-[22px] px-4 py-3 flex items-center space-x-3 space-x-reverse">
                <span class="w-11 h-11 rounded-full {{ $c['state'] === 'done' ? 'bg-green text-white' : 'bg-gold text-on-gold' }} flex items-center justify-center font-bold flex-shrink-0">{{ $c['state'] === 'done' ? '✓' : $k->initial() }}</span>
                <a href="{{ route('app.today', $k) }}" class="flex-1 min-w-0">
                    <div class="text-[18px] font-bold truncate">{{ $k->name }}</div>
                    <div class="text-[15px] text-muted truncate">
                        @if ($c['state'] === 'new') حفظ: {{ $c['new']['name'] }} {{ ar($c['new']['from']) }}{{ $c['new']['to'] > $c['new']['from'] ? ' – '.ar($c['new']['to']) : '' }}
                        @elseif ($c['state'] === 'review') مراجعة: {{ $c['review']['name'] }} {{ ar($c['review']['from']) }} – {{ ar($c['review']['to']) }}
                        @elseif ($c['state'] === 'done') خلّص النهارده ✓
                        @elseif ($c['state'] === 'off') إجازة
                        @else لسه مفيش خطة @endif
                    </div>
                </a>
                @if ($c['state'] === 'new' || $c['state'] === 'review')
                    <a href="{{ route('app.session', $c['state'] === 'review' ? [$k, 'kind' => 'review'] : [$k]) }}" data-primary class="h-14 px-5 rounded-[18px] bg-gold text-on-gold text-[18px] font-bold flex items-center">ابدأ</a>
                @elseif ($c['state'] === 'plan')
                    <a href="{{ route('app.plan.setup', $k) }}" class="h-14 px-4 rounded-[18px] border-2 border-accent text-accent text-[16px] font-bold flex items-center">خطة</a>
                @endif
            </div>
        @endforeach
    </div>
</div>
@endsection
