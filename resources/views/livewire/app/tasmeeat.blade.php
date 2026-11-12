{{-- UPDATE-05 W3 «التسميعات»: every session + status; tap → result / review --}}
@php($chip = ['uploading' => ['بيترفع', 'bg-paper text-muted'], 'queued' => ['بيتحلل', 'bg-gold-soft text-gold-ink'], 'processing' => ['بيتحلل', 'bg-gold-soft text-gold-ink'],
    'done' => ['جاهز للمراجعة', 'bg-mint text-accent'], 'needs_review' => ['محتاج مراجعة', 'bg-gold-soft text-gold-ink'], 'reviewed' => ['اتراجع ✓', 'bg-mint text-accent'], 'failed' => ['فشل التحليل', 'bg-red-soft text-red']])
<div class="space-y-3" x-data x-on:visibilitychange.document="if (document.visibilityState === 'visible') $wire.$refresh()">{{-- UPDATE-06 W1: no background polling --}}
    <div class="flex items-center justify-between">
        <h1 class="m-0 text-xl font-bold">{{ $child ? 'تسميعات '.explode(' ', $child->name)[0] : 'التسميعات' }}</h1>
        @if ($child && \Illuminate\Support\Facades\Route::has('app.tasmee'))<a href="{{ route('app.tasmee', $child) }}" class="min-h-[44px] px-4 flex items-center rounded-btn bg-deep text-on-deep font-bold text-sm">سمّع جديد</a>@endif
    </div>
    <div class="flex -m-1">
        <button type="button" class="m-1 min-h-[44px] px-4 rounded-full font-bold text-sm border-[1.5px] {{ $filter === 'review' ? 'bg-deep border-deep text-on-deep' : 'border-pill-line' }}" wire:click="$set('filter', 'review')">محتاج مراجعة @if ($pending)({{ ar($pending) }})@endif</button>
        <button type="button" class="m-1 min-h-[44px] px-4 rounded-full font-bold text-sm border-[1.5px] {{ $filter === 'all' ? 'bg-deep border-deep text-on-deep' : 'border-pill-line' }}" wire:click="$set('filter', 'all')">الكل</button>
    </div>
    @forelse ($rows as $row)
        @if ($row['auto'])
            @php($v = $row['v'])
            @php($c = $chip[$v->status] ?? [$v->status, 'bg-paper'])
            <div class="bg-surface rounded-card border border-line p-3 flex items-center" wire:key="v{{ $v->id }}">
                <a href="{{ route('app.voice.show', [$v->child_id, $v->id]) }}" class="flex-1 min-w-0">
                    <div class="font-bold text-[15px] truncate">🎙 {{ $row['parts'] }}</div>
                    <div class="text-xs text-muted">@if (! $child){{ $names[$row['child']] ?? '' }} · @endif{{ \App\Support\Ar::date($row['t']) }} · آلي</div>
                </a>
                <span class="text-[12px] font-bold rounded-full px-2 py-1 mx-2 {{ $c[1] }}">{{ $c[0] }}</span>
                @if ($row['score'] !== null)<span class="text-lg font-bold min-w-[40px] text-left">{{ \App\Support\Ar::num($row['score']) }}</span>@endif
                @if ($v->status === 'failed' && $v->audio_path && ! $v->audio_deleted_at)<button type="button" class="min-h-[44px] px-3 text-sm font-bold text-accent underline" wire:click="retry({{ $v->id }})">حاول تاني</button>@endif
            </div>
        @else
            @php($r = $row['r'])
            <div class="bg-surface rounded-card border border-line p-3 flex items-center" wire:key="r{{ $r->id }}">
                <div class="flex-1 min-w-0">
                    <div class="font-bold text-[15px] truncate">{{ $row['parts'] }}</div>
                    <div class="text-xs text-muted">@if (! $child){{ $names[$row['child']] ?? '' }} · @endif{{ \App\Support\Ar::date($row['t']) }} · {{ $r->source === 'self' ? 'ذاتي' : ($r->source === 'home' ? 'من البيت' : ($r->recorder?->name ?? '')) }}@if ($r->adjusted_by) · معدّل@endif</div>
                </div>
                <span class="text-[12px] font-bold rounded-full px-2 py-1 mx-2 bg-mint text-accent">{{ $r->grade }}</span>
                <span class="text-lg font-bold min-w-[40px] text-left">{{ \App\Support\Ar::num($row['score']) }}</span>
            </div>
        @endif
    @empty
        <div class="bg-surface rounded-card p-5 text-center text-sm text-muted">{{ $filter === 'review' ? 'مفيش تسميعات محتاجة مراجعة دلوقتي ✓' : 'لسه مفيش تسميعات.' }}</div>
    @endforelse
</div>
