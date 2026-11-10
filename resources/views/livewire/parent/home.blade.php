<div class="space-y-3">
    <h1 class="text-xl font-bold">أولادي</h1>
    @forelse ($cards as $k)
        @php($c = $k['child'])
        <div class="bg-white rounded-card border border-line p-3.5 space-y-3">
            <a href="{{ route('app.map', $c) }}" class="flex items-center">
                <span class="w-11 h-11 rounded-full bg-gold text-deep flex items-center justify-center font-bold text-lg ml-3 flex-shrink-0">{{ $c->initial() }}</span>
                <span class="flex-1 min-w-0"><span class="block font-bold">{{ $c->name }}</span><span class="block text-xs text-muted truncate">{{ $c->subtitle() }}@if ($k['family']) · أنت المحفظ في البيت@endif</span></span>
                @if ($k['eval'])<span class="text-white rounded-full px-2.5 py-1 text-sm font-bold" style="background: {{ $k['eval']->level_color }}">{{ ar($k['eval']->final_score) }}</span>@endif
            </a>
            <div class="grid grid-cols-4 gap-1.5">
                @foreach (['strong' => ['bg-green', 'متين'], 'review' => ['bg-gold', 'يراجَع'], 'weak' => ['bg-red', 'بيتنسي'], 'none' => ['bg-sand', 'لسه']] as $key => [$bg, $l])
                    <div class="bg-paper rounded-tile py-1.5 flex flex-col items-center"><span class="w-2.5 h-2.5 rounded-sm {{ $bg }}"></span><strong class="text-sm">{{ ar($k['counts'][$key]) }}</strong><span class="text-[10px] text-muted">{{ $l }}</span></div>
                @endforeach
            </div>
            <div class="text-sm space-y-1">
                @if ($k['plan']['new'])<div>حفظ النهارده: <b>{{ $k['plan']['new']['name'] }} {{ ar($k['plan']['new']['from']) }}–{{ ar($k['plan']['new']['to']) }}</b> + مراجعة {{ ar(count($k['plan']['near']) + count($k['plan']['far'])) }} مقطع</div>@endif
                @if ($k['goal'])<div>الهدف: {{ $k['goal']->title }}: {{ \App\Services\Plan\GoalService::statusLabel($k['goal']->forecast_status) }}</div>@endif
                @if ($k['last'])<div class="text-muted text-xs">آخر تسميع: {{ app(\App\Services\Quran\QuranRepo::class)->name($k['last']->surah_no) }} — {{ \App\Support\Ar::num($k['last']->final_score) }} {{ $k['last']->grade }} · {{ \App\Support\Ar::date($k['last']->recorded_at) }}</div>@endif
            </div>
            <div class="grid grid-cols-4 gap-1.5 text-xs font-bold text-center">
                <a href="{{ route('app.map', $c) }}" class="min-h-[44px] flex items-center justify-center rounded-btn bg-paper">الخريطة</a>
                <a href="{{ route('app.plan', $c) }}" class="min-h-[44px] flex items-center justify-center rounded-btn bg-paper">الخطة</a>
                <a href="{{ route('app.eval', $c) }}" class="min-h-[44px] flex items-center justify-center rounded-btn bg-paper">التقييم</a>
                <a href="{{ route('app.record', $c) }}" class="min-h-[44px] flex items-center justify-center rounded-btn bg-paper">سجّل من البيت</a>
            </div>
            @if (Route::has('reports.weekly'))<a href="{{ route('reports.weekly', $c) }}" class="block text-xs font-bold text-green">التقارير الأسبوعية ←</a>@endif
        </div>
    @empty
        <div class="bg-white rounded-card p-4 text-sm text-muted">مفيش أطفال مربوطين بحسابك. كلم إدارة الدار.</div>
    @endforelse
</div>
