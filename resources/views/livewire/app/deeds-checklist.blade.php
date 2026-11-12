@php
    $ic = ['sun' => 'M12 4V2M12 22v-2M4 12H2M22 12h-2M5 5l1.5 1.5M17.5 17.5L19 19M5 19l1.5-1.5M17.5 6.5L19 5M12 17a5 5 0 1 0 0-10 5 5 0 0 0 0 10z', 'moon' => 'M21 13A9 9 0 1 1 11 3a7 7 0 0 0 10 10z', 'bed' => 'M3 18V8M3 14h18v4M21 14v-3a3 3 0 0 0-3-3h-7v6', 'book' => 'M3 4h7a2 2 0 0 1 2 2v14a2 2 0 0 0-2-2H3zM21 4h-7a2 2 0 0 0-2 2v14a2 2 0 0 1 2-2h7z', 'heart' => 'M12 21s-7-4.5-9-9a5 5 0 0 1 9-3 5 5 0 0 1 9 3c-2 4.5-9 9-9 9z', 'hand' => 'M7 11V6a2 2 0 0 1 4 0v5M11 10V4a2 2 0 0 1 4 0v6M15 10V6a2 2 0 0 1 4 0v8a7 7 0 0 1-7 7h-1a6 6 0 0 1-5-3l-3-5a2 2 0 0 1 3-2l2 2', 'star' => 'M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z'];
    $kid = $mode === 'kid';
@endphp
{{-- UPDATE-06 W3: a tap is saved LOCALLY first (instant, offline) and uploaded by the outbox; refreshed when synced --}}
<div class="bg-surface rounded-2xl p-3.5 space-y-3 {{ $kid ? 'text-[16px]' : '' }}"
     x-data="{ local: {}, srv: @js($items->mapWithKeys(fn ($i) => [$i->id => optional($logs[$i->id] ?? null)->status])),
               cur(id) { return id in this.local ? this.local[id] : this.srv[id] },
               deed(id, st) { this.local[id] = st === 'clear' ? null : st; window.khotaOutbox.queue('deed', { child: {{ $c->id }}, day: @js($day), item: id, status: st }) } }"
     x-on:khota-sync.window="if ($event.detail.pending === 0 && Object.keys(local).length) { local = {}; $wire.$refresh() }">
    <div class="flex items-center">
        <svg width="46" height="46" viewBox="0 0 36 36" class="ml-3 flex-shrink-0" aria-hidden="true"><circle cx="18" cy="18" r="15" fill="none" stroke="#E3F0E8" stroke-width="5"/><circle cx="18" cy="18" r="15" fill="none" stroke="#1E6B47" stroke-width="5" stroke-dasharray="{{ round(94.2 * $week['percent'] / 100, 1) }} 94.2" transform="rotate(-90 18 18)"/></svg>
        <div class="flex-1"><div class="font-bold text-[17px]">{{ $kid ? 'طاعاتي' : 'طاعات '.explode(' ', $c->name)[0] }}</div>
            <div class="text-sm text-muted">تقييم الأسبوع {{ \App\Support\Ar::pct($week['percent']) }} · {{ ar($week['points']) }} نقطة</div></div>
    </div>
    <div class="text-sm text-green font-bold">{{ $encourage }}</div>
    @if (count($days) > 1)
        <div class="flex flex-wrap -m-[3px]">
            @foreach ($days as $d)
                <button type="button" wire:click="setDay('{{ $d->toDateString() }}')" class="m-[3px] min-h-[48px] px-3 rounded-full text-[13px] font-bold border-[1.5px] {{ $day === $d->toDateString() ? 'bg-deep border-deep text-on-deep' : 'bg-surface border-pill-line' }}">{{ $d->isToday() ? 'النهارده' : \App\Support\Ar::DAYS[$d->dayOfWeek] }}</button>
            @endforeach
        </div>
    @endif
    @if ($mode === 'parent' && $pending)
        <button type="button" wire:click="confirmAll" class="w-full min-h-[48px] rounded-btn bg-gold text-on-gold font-bold">أكّد الكل ({{ ar($pending) }} مستني تأكيدك)</button>
    @endif
    <div class="divide-y divide-line">
        @foreach ($items as $i)
            @php($l = $logs[$i->id] ?? null)
            <div class="py-2.5 flex items-center flex-wrap" wire:key="d-{{ $i->id }}-{{ $day }}">
                <x-icon :d="$ic[$i->icon] ?? $ic['star']" :size="22" class="ml-2 text-ornament flex-shrink-0" />
                <span class="flex-1 min-w-[120px] font-bold">{{ $i->name_ar }}
                    @if ($l && ! $l->confirmed_at && $l->status !== 'missed')<span class="text-[11px] font-normal text-gold-ink">· {{ $kid ? 'مستني تأكيد بابا/ماما' : 'علّمها الطفل — مستني تأكيدك' }}</span>@endif
                    @if ($l && $l->recorded_by_role === 'auto')<span class="text-[11px] font-normal text-green">· اتسجلت من التسميع/الاستماع</span>@endif
                </span>
                @if ($mode === 'teacher' || ! $open)
                    <span class="text-sm {{ $l && $l->status !== 'missed' ? 'text-green font-bold' : 'text-muted' }}">{{ $l ? ['done' => 'تمت', 'late' => 'متأخر', 'missed' => 'فاتت'][$l->status] : '—' }}</span>
                @elseif ($i->kind === 'prayer')
                    <span class="flex">
                        @foreach (['done' => 'في وقتها', 'late' => 'متأخر', 'missed' => 'فاتت'] as $st => $lab)
                            <button type="button" x-on:click="deed({{ $i->id }}, '{{ $st }}')" class="mr-1 min-h-[48px] px-2.5 rounded-btn border-[1.5px] text-[13px] font-bold"
                                :class="cur({{ $i->id }}) === '{{ $st }}' ? '{{ $st === 'missed' ? 'bg-sand border-sand text-ink' : 'bg-green border-green text-white' }}' : 'bg-surface border-pill-line'">{{ $lab }}</button>
                        @endforeach
                    </span>
                @else
                    <button type="button" x-on:click="deed({{ $i->id }}, cur({{ $i->id }}) ? 'clear' : 'done')" @disabled($l && $l->confirmed_at && $kid)
                            class="min-h-[48px] min-w-[96px] px-3 rounded-btn border-[1.5px] font-bold text-[14px]" :class="cur({{ $i->id }}) ? 'bg-green border-green text-white' : 'bg-surface border-pill-line'"
                            x-text="cur({{ $i->id }}) ? 'تمت ✓' : 'عملتها'">{{ $l ? 'تمت ✓' : 'عملتها' }}</button>
                    @if ($mode === 'parent' && $l && ! $l->confirmed_at)<button type="button" x-on:click="deed({{ $i->id }}, 'done')" class="mr-1 min-h-[48px] px-2 rounded-btn bg-gold text-on-gold text-[13px] font-bold">تأكيد</button>@endif
                @endif
            </div>
        @endforeach
    </div>
    @if ($kid)<p class="text-xs text-muted">كل طاعة بتسقي بستانك. اليوم اللي يفوت مبيشيلش نقط كسبتها.</p>@endif
</div>
