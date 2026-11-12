<div class="bg-surface rounded-card p-3.5 space-y-2">
    <strong class="text-[15px]">آخر التسميع</strong>
    @forelse ($rows as $r)
        <div class="flex items-center border-t border-line pt-2 text-sm" wire:key="h-{{ $r->id }}">
            <div class="flex-1 min-w-0">
                <div class="font-bold truncate">{{ app(\App\Services\Quran\QuranRepo::class)->name($r->surah_no) }} {{ ar($r->ayah_from) }}–{{ ar($r->ayah_to) }} <span class="text-xs text-muted font-normal">· {{ \App\Models\Recitation::KINDS[$r->kind] ?? '' }}</span></div>
                <div class="text-xs text-muted">{{ \App\Support\Ar::date($r->recorded_at) }} · {{ $r->recorder?->name }}@if ($r->source !== 'halaqa') · {{ ['home' => 'من البيت', 'self' => 'ذاتي', 'audio_review' => 'تسجيل صوتي', 'auto' => 'آلي'][$r->source] ?? $r->source }}@endif</div>
            </div>
            <div class="text-left">
                <div class="font-bold" style="color: {{ $r->final_score >= 9 ? '#1E6B47' : ($r->final_score >= 7.5 ? '#8A5A0B' : '#B4310A') }}">{{ \App\Support\Ar::num($r->final_score) }} <span class="text-xs">{{ $r->grade }}</span></div>
                @if ($r->isAdjusted())<div class="text-[10px] text-muted">آلي {{ \App\Support\Ar::num($r->auto_score) }} <x-adjusted-tag /></div>@endif
            </div>
        </div>
    @empty
        <div class="text-sm text-muted">لسه مفيش تسميع.</div>
    @endforelse
    {{ $rows->links() }}
    @if ($prior->isNotEmpty())
        <details class="border-t border-line pt-2">
            <summary class="text-sm font-bold min-h-[44px] flex items-center cursor-pointer">رصيد سابق ({{ ar($prior->count()) }} سورة) — كان حافظه قبل «خُطا»</summary>
            <ul class="text-xs space-y-1 pt-1">
                @foreach ($prior as $e)
                    @php($n = app(\App\Services\Quran\QuranRepo::class)->ayatCount($e->surah_no))
                    <li class="flex justify-between space-x-2"><span>{{ app(\App\Services\Quran\QuranRepo::class)->name($e->surah_no) }}@if ($e->ayah_from > 1 || $e->ayah_to < $n) {{ ar($e->ayah_from) }}–{{ ar($e->ayah_to) }}@endif</span>
                        <span class="text-muted">{{ \App\Services\Memory\PriorBalanceService::LEVELS[$e->level][0] ?? '' }} · {{ $e->setBy?->name }} · {{ \App\Support\Ar::date($e->updated_at) }}</span></li>
                @endforeach
            </ul>
        </details>
    @endif
</div>
