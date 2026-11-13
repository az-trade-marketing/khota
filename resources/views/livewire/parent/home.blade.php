<div class="space-y-3">
    <div class="flex items-center justify-between"><h1 class="text-xl font-bold">أولادي</h1><span class="flex items-center space-x-1">@if ($canAdd && $cards->isNotEmpty())<a href="{{ route('parent.children.new') }}" class="min-h-[44px] px-3 rounded-btn bg-deep text-on-deep text-sm font-bold flex items-center">+ أضف طفل</a>@endif<x-help screen="home" /></span></div>
    @if (! auth()->user()->pref('tip_goal') && $cards->isNotEmpty())
        <div class="bg-mint text-accent rounded-card p-3 text-sm flex items-start" x-data="{ on: true }" x-show="on">
            <span class="flex-1 leading-6"><b>نصيحة:</b> اضغط «حدد هدف» تحت اسم كل طفل واختار هيحفظ إيه وفي قد إيه — وإحنا هنقسّمها على الأيام ونتابع معاك.</span>
            <button type="button" class="font-bold min-h-[48px] px-2" x-on:click="on = false; $wire.dismissTip()">تمام</button>
        </div>
    @endif
    @forelse ($cards as $k)
        @php($c = $k['child'])
        <div class="bg-surface rounded-card border border-line p-3.5 space-y-3">
            <a href="{{ route('app.map', $c) }}" class="flex items-center">
                <span class="w-12 h-12 rounded-full bg-gold text-on-gold flex items-center justify-center font-bold text-lg ml-3 flex-shrink-0">{{ $c->initial() }}</span>
                <span class="flex-1 min-w-0"><span class="block font-bold">{{ $c->name }}</span><span class="block text-xs text-muted truncate">{{ $c->subtitle() }}@if ($k['family']) · أنت المحفظ في البيت@endif</span></span>
                @if ($k['eval'])<span class="text-white rounded-full px-2.5 py-1 text-sm font-bold" style="background: {{ $k['eval']->level_color }}">{{ ar($k['eval']->final_score) }}</span>@endif
            </a>
            <div class="grid grid-cols-4 gap-1.5">
                @foreach (['strong' => ['bg-green', 'متين'], 'review' => ['bg-gold', 'يراجَع'], 'weak' => ['bg-red', 'بيتنسي'], 'none' => ['bg-sand', 'لسه']] as $key => [$bg, $l])
                    <div class="bg-paper rounded-tile py-1.5 flex flex-col items-center"><span class="w-2.5 h-2.5 rounded-sm {{ $bg }}"></span><strong class="text-sm">{{ ar($k['counts'][$key]) }}</strong><span class="text-[10px] text-muted">{{ $l }}</span></div>
                @endforeach
            </div>
            <div class="text-sm space-y-1">
                @if ($k['plan']['new'])<div>حفظ النهارده: <b>{{ $k['plan']['new']['name'] }} {{ ar($k['plan']['new']['from']) }}–{{ ar($k['plan']['new']['to']) }}</b> + مراجعة {{ ar(count($k['plan']['near']) + count($k['plan']['far'])) }} جزء</div>@endif
                @if ($k['goal'])
                    <div>الهدف: <b>{{ $k['goal']->title }}</b> لحد {{ \App\Support\Ar::date($k['goal']->due_date) }} — {{ \App\Services\Plan\GoalService::statusLabel($k['goal']->forecast_status) }}</div>
                @else
                    <div class="bg-gold-soft text-gold-ink rounded-btn p-2.5 font-bold">لسه مفيش هدف — حدد هدف عشان نتابع {{ explode(' ', $c->name)[0] }}</div>
                @endif
                @if ($k['last'])<div class="text-muted text-xs">آخر تسميع: {{ app(\App\Services\Quran\QuranRepo::class)->name($k['last']->surah_no) }} — {{ \App\Support\Ar::num($k['last']->final_score) }} {{ $k['last']->grade }} · {{ \App\Support\Ar::date($k['last']->recorded_at) }}</div>@endif
            </div>
            @can('setGoal', $c)
                <a href="{{ route('app.plan.setup', $c->id) }}" wire:navigate class="flex items-center justify-center text-center w-full min-h-[52px] rounded-btn bg-deep text-on-deep font-bold text-[16px]">{{ $k['goal'] ? 'عدّل الهدف' : 'حدد هدف' }}</a>
            @endcan
            <div class="grid grid-cols-4 gap-1.5 text-xs font-bold text-center">
                <a href="{{ route('app.map', $c) }}" class="min-h-[48px] flex items-center justify-center rounded-btn bg-paper">الخريطة</a>
                <a href="{{ route('app.plan', $c) }}" class="min-h-[48px] flex items-center justify-center rounded-btn bg-paper">الخطة</a>
                <a href="{{ route('app.eval', $c) }}" class="min-h-[48px] flex items-center justify-center rounded-btn bg-paper">التقييم</a>
                <a href="{{ route('app.deeds', $c) }}" class="min-h-[48px] flex items-center justify-center rounded-btn bg-paper">طاعاته</a>
            </div>
            @can('teach', $c)<a href="{{ route('app.prior', $c) }}" class="block text-xs font-bold text-accent">حافظ إيه قبل كده؟ (الرصيد السابق) ←</a>@endcan
            @if (Route::has('app.reports'))<a href="{{ route('app.reports', $c) }}" class="block text-xs font-bold text-green">التقارير الأسبوعية ←</a>@endif
        </div>
    @empty
        @if ($canAdd)
            <div class="bg-surface rounded-card border border-line p-5 text-center space-y-3">
                <div class="text-4xl" aria-hidden="true">🌱</div>
                <div class="font-bold">أهلًا بيك في «خُطى»</div>
                <p class="text-sm text-muted leading-6">ضيف أولادك واحد واحد: الاسم والسن، وبعدين اللي حافظينه قبل كده، وبعدين الهدف — وإحنا هنعمل خطة كل يوم.</p>
                <a href="{{ route('parent.children.new') }}" class="w-full inline-flex items-center justify-center min-h-[52px] rounded-btn bg-deep text-on-deep font-bold">+ أضف طفل</a>
            </div>
        @else
            <div class="bg-surface rounded-card p-4 text-sm text-muted">مفيش أطفال مربوطين بحسابك. كلم إدارة الدار.</div>
        @endif
    @endforelse
</div>
