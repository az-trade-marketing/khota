@php($pl = fn ($p) => \App\Services\Reports\PdfReports::periodLabel($p))
<div class="space-y-4">
    <select wire:model.live="period" class="min-h-[44px] rounded-btn border border-pill-line bg-surface px-3" aria-label="الشهر">@foreach ($periods as $p)<option value="{{ $p }}">{{ $pl($p) }}</option>@endforeach</select>
    <div class="grid lg:grid-cols-2 gap-4">
        <x-card title="تقارير التقييم (PDF)">
            <div class="space-y-1">
                <a class="block text-green font-bold min-h-[36px]" target="_blank" href="{{ route('admin.evaluations.pdf', ['period' => $period]) }}">الدار كلها</a>
                @foreach ($halaqat as $h)<a class="block text-green font-bold min-h-[36px]" target="_blank" href="{{ route('admin.evaluations.pdf', ['period' => $period, 'halaqa' => $h->id]) }}">{{ $h->name }}</a>@endforeach
                <a class="block text-green font-bold min-h-[36px]" target="_blank" href="{{ route('admin.evaluations.pdf', ['period' => $period, 'halaqa' => 'none']) }}">أطفال الأسرة</a>
                <div class="text-xs text-muted">تقرير كل طفل من صفحة «التقييمات الشهرية» (زرار PDF).</div>
            </div>
        </x-card>
        <x-card title="كشوف الحضور (PDF)">
            @foreach ($halaqat as $h)<a class="block text-green font-bold min-h-[36px]" target="_blank" href="{{ route('attendance.pdf', [$h, 'period' => $period]) }}">{{ $h->name }}</a>@endforeach
        </x-card>
        @if (Route::has('admin.export'))
        <x-card title="تصدير Excel">
            @foreach (['children' => 'الأطفال', 'evaluations' => 'التقييمات', 'recitations' => 'التسميع', 'attendance' => 'الحضور', 'parents' => 'أولياء الأمور', 'teachers' => 'المحفظين'] as $k => $l)
                <a class="block text-green font-bold min-h-[36px]" href="{{ route('admin.export', ['list' => $k, 'period' => $period]) }}">{{ $l }}</a>
            @endforeach
        </x-card>
        @endif
    </div>
</div>
