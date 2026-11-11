@extends('layouts.app')
@section('content')
<div class="space-y-3">
    <div class="flex items-center justify-between"><h1 class="text-xl font-bold">التقارير الأسبوعية</h1>
        @if (auth()->user()->can('teach', $child) || auth()->user()->isStaffWide())
            <form method="POST" action="{{ route('app.reports.build', $child) }}">@csrf<button class="min-h-[40px] px-3 rounded-btn border border-accent text-accent text-sm font-bold">اعمل تقرير دلوقتي</button></form>
        @endif
    </div>
    @forelse ($rows as $r)
        <a href="{{ route('app.reports.show', [$child, $r]) }}" class="flex items-center bg-surface rounded-card p-3 border border-line text-sm">
            <span class="flex-1">{{ \App\Support\Ar::date($r->week_start) }} – {{ \App\Support\Ar::date($r->week_end) }}</span>
            <span class="text-muted">{{ \App\Support\Ar::num($r->data['pages'], 1) }} صفحة · {{ ar($r->data['recitations']) }} تسميع</span>
        </a>
    @empty
        <div class="bg-surface rounded-card p-4 text-sm text-muted">لسه مفيش تقارير — بتتعمل كل أسبوع يوم {{ \App\Support\Ar::DAYS[(int) $settings->get('report_day', 4)] }}.</div>
    @endforelse
</div>
@endsection
