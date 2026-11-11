@php($d = $r->data)
<div class="space-y-3">
    <div class="bg-deep text-on-deep rounded-2xl p-4">
        <div class="text-xs text-head-sub">التقرير الأسبوعي · {{ \App\Support\Ar::date($r->week_start) }} – {{ \App\Support\Ar::date($r->week_end) }}</div>
        <div class="text-xl font-bold">{{ $r->child->name }}</div>
        <div class="grid grid-cols-3 gap-2 text-center mt-3">
            <div><div class="text-xl font-bold">{{ \App\Support\Ar::num($d['pages'], 1) }}</div><div class="text-xs text-head-sub">صفحة جديدة</div></div>
            <div><div class="text-xl font-bold">{{ ar($d['recitations']) }}</div><div class="text-xs text-head-sub">تسميع</div></div>
            <div><div class="text-xl font-bold">{{ $d['avg'] !== null ? \App\Support\Ar::num($d['avg']) : '—' }}</div><div class="text-xs text-head-sub">متوسط الدرجة</div></div>
        </div>
    </div>
    <div class="bg-surface rounded-card p-3.5 text-sm space-y-1.5">
        @if ($d['new'])<div><b>اتحفظ جديد:</b> {{ implode('، ', $d['new']) }}</div>@endif
        <div><b>خريطة الحفظ:</b> متين {{ ar($d['counts']['strong']) }} · يراجَع {{ ar($d['counts']['review']) }} · بيتنسي {{ ar($d['counts']['weak']) }} مقطع</div>
        @if ($d['attendance'])<div><b>الحضور:</b> @foreach ($d['attendance'] as $s => $n){{ \App\Models\Attendance::STATUSES[$s] ?? $s }} {{ ar($n) }}@if (! $loop->last) · @endif @endforeach</div>@endif
        @if ($d['next'])<div><b>الأسبوع الجاي:</b> {{ $d['next'] }}</div>@endif
        @if ($d['review'])<div><b>مراجعة:</b> {{ implode('، ', $d['review']) }}</div>@endif
    </div>
    @if ($r->teacher_note)<div class="bg-mint text-accent rounded-card p-3.5 text-sm"><b>كلمة المحفظ:</b> {{ $r->teacher_note }}</div>@endif
</div>
