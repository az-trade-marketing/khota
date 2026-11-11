@php
    $months = \App\Support\Ar::MONTHS;
    $pLabel = fn ($p) => $months[(int) substr($p, 5, 2) - 1].' '.\App\Support\Ar::digits(substr($p, 0, 4));
    $first = explode(' ', $child->name)[0];
@endphp
<div class="space-y-3.5">
    <div class="flex items-center justify-between">
        <div class="flex items-center"><h1 class="m-0 text-xl font-bold">التقييم الشهري</h1><x-help screen="eval" class="mr-2" /></div>
        @if ($periods->count())
            <select wire:model.live="period" class="min-h-[48px] rounded-full border-[1.5px] border-pill-line bg-surface px-2 text-[13px] font-bold" aria-label="الشهر">
                @foreach ($periods as $p)<option value="{{ $p }}">{{ $pLabel($p) }}</option>@endforeach
            </select>
        @endif
    </div>
    @if (! $e)
        <div class="bg-surface rounded-card p-4 text-sm text-muted">لسه مفيش تقييم للشهر ده — التقييم بيتحسب أول كل شهر.</div>
    @else
        @php($d = $e->details ?? [])
        <div class="bg-deep text-on-deep rounded-2xl p-4 flex items-center">
            <div class="w-[78px] h-[78px] rounded-full flex flex-col items-center justify-center flex-shrink-0 ml-3.5" style="background: {{ $e->level_color }}">
                <span class="text-[26px] font-bold leading-8">{{ ar($e->final_score) }}</span><span class="text-[11px]">من ١٠٠</span>
            </div>
            <div class="flex flex-col flex-1">
                <span class="text-xs text-head-sub">المستوى حسب لائحة الدار</span>
                <span class="text-xl font-bold">{{ $e->level }}</span>
                <span class="text-[13px] text-head-sub">فئة السن {{ $e->band?->name ?? '—' }} @if ($e->locked_at)· مقفول ✓@endif</span>
            </div>
        </div>

        <div class="bg-surface rounded-card p-3.5 space-y-2.5">
            <div class="flex justify-between items-baseline"><strong class="text-[15px]">مكونات الدرجة</strong><span class="text-[11px] text-muted">الأوزان تعدّلها الإدارة</span></div>
            @php($wsum = array_sum($e->weights ?? []))
            @foreach (array_filter($e->weights ?? [], fn ($x) => $x > 0) as $k => $w)
                @php($score = (int) round($e->components[$k] ?? 0))
                <div class="space-y-1">
                    <div class="flex items-center">
                        <span class="flex-1 text-sm font-bold">{{ $comps[$k]->name_ar ?? $k }}</span>
                        <span class="text-sm font-bold w-[34px] text-center">{{ ar($score) }}</span>
                        <span class="text-xs w-[64px] text-center text-text-2">وزن {{ \App\Support\Ar::pct($wsum ? $w / $wsum * 100 : 0) }}</span>
                    </div>
                    <div class="h-1.5 bg-track rounded overflow-hidden"><div class="h-1.5 bg-green" style="width: {{ min(100, $score) }}%"></div></div>
                    <span class="text-xs text-muted">
                        @switch($k)
                            @case('quality') متوسط درجات التسميع الشهر ده ({{ \App\Support\Ar::num($d['avg_score'] ?? 0) }} من ١٠ · {{ ar($d['recitations'] ?? 0) }} تسميع) @break
                            @case('achievement') {{ \App\Support\Ar::pct($d['achievement_raw'] ?? 0) }} من المتوقع لفئة {{ $e->band?->name }} (أقصى درجة ١٠٠) @break
                            @case('retention') متوسط ثبات الحفظ في الخريطة آخر الشهر @break
                            @case('commitment') {{ ar($d['attended'] ?? 0) }} من {{ ar($d['scheduled'] ?? 0) }} {{ $child->halaqa_id ? 'حصة' : 'يوم' }} @break
                        @endswitch
                    </span>
                </div>
            @endforeach
        </div>

        <div class="bg-surface rounded-card p-3.5 space-y-2">
            <strong class="text-[15px]">المتوقع حسب السن (لائحة الدار)</strong>
            @foreach ($bands as $b)
                <div class="flex text-[13px] px-2.5 py-2 rounded-lg {{ $b->id === $e->age_band_id ? 'bg-mint text-accent font-bold' : 'bg-paper text-text-2' }}">
                    <span class="flex-1">{{ $b->name }}</span><span class="font-bold">{{ $b->expected_pages_month == 2 ? 'صفحتين' : ($b->expected_pages_month == 1 ? 'صفحة' : \App\Support\Ar::num($b->expected_pages_month).' '.($b->expected_pages_month > 10 ? 'صفحة' : 'صفحات')) }} / شهر</span>
                </div>
            @endforeach
            <span class="text-xs text-muted">{{ $first }} حفظ {{ \App\Support\Ar::num($d['pages'] ?? 0, 1) }} صفحة الشهر ده = {{ \App\Support\Ar::pct($d['achievement_raw'] ?? 0) }} من المتوقع لسنه</span>
        </div>

        @can('seePeers', $child)
        <div class="bg-surface rounded-card p-3.5 space-y-2.5">
            <strong class="text-[15px]">مقارنة بالأقران</strong>
            <div class="flex flex-wrap -m-[3px]">
                @foreach (['age' => 'نفس السن', 'halaqa' => 'نفس الحلقة', 'dar' => 'كل الدار'] as $k => $l)
                    @if ($k !== 'halaqa' || $child->halaqa_id)<x-pill class="m-[3px]" :on="$group === $k" wire:click="$set('group', '{{ $k }}')">{{ $l }}</x-pill>@endif
                @endforeach
            </div>
            @php($pos = fn ($v) => max(0, min(100, ($v - 50) * 2)))
            <div class="relative h-11 bg-paper rounded-tile" dir="ltr">
                @foreach ($peers as $i => $v)
                    <span class="absolute w-2.5 h-2.5 rounded-full" style="background: var(--peer-dot); top: {{ 8 + ($i % 3) * 10 }}px; left: calc({{ $pos($v) }}% - 5px)"></span>
                @endforeach
                <span class="absolute w-[18px] h-[18px] rounded-full bg-gold border-[3px] border-accent" style="top: 10px; left: calc({{ $pos($e->final_score) }}% - 12px)" aria-label="{{ $first }}"></span>
            </div>
            <div class="flex justify-between text-[11px] text-muted" dir="ltr"><span>٥٠</span><span>٧٥</span><span>١٠٠</span></div>
            @php($pct = ['age' => $e->percentile_age, 'halaqa' => $e->percentile_halaqa, 'dar' => $e->percentile_dar][$group])
            @php($gname = ['age' => 'أقرانه في نفس السن بالدار', 'halaqa' => 'زملائه في الحلقة', 'dar' => 'كل أطفال الدار'][$group])
            <div class="text-sm leading-[1.7]">
                @if ($pct === null) مجموعة صغيرة ({{ ar($groupSize) }} أطفال) — النسبة بتظهر لما المجموعة تبقى ٥ أو أكتر.
                @else {{ $first }} أعلى من <strong class="text-green">{{ \App\Support\Ar::pct($pct) }}</strong> من {{ $gname }} ({{ ar($groupSize) }} طفل). @endif
            </div>
            <div class="text-xs text-muted leading-[1.6]">المقارنة دي بتظهر للإدارة والمحفظ وولي الأمر بس. الطفل بيشوف مقارنته بنفسه.</div>
        </div>
        @endcan
        @if ($e->teacher_comment)
            <div class="bg-mint text-accent rounded-card p-3.5 text-sm"><strong>كلمة المحفظ:</strong> {{ $e->teacher_comment }}</div>
        @endif
    @endif
    @can('viewDeeds', $child)
        @php($ds = app(\App\Services\Deeds\DeedService::class))
        @php($wk = $ds->summary($child, $ds->weekStart(now()), now()))
        <a href="{{ route('app.deeds', $child) }}" class="flex items-center bg-surface rounded-card p-3.5">
            <span class="flex-1"><b>تقييم الطاعات (الأسبوع ده)</b><span class="block text-sm text-muted">{{ \App\Support\Ar::pct($wk['percent']) }} من الطاعات المطلوبة · {{ ar($wk['points']) }} نقطة</span></span><span class="text-accent font-bold">←</span>
        </a>
    @endcan
    <livewire:app.history :child="$child" :key="'eh-'.$child->id" lazy />
</div>
