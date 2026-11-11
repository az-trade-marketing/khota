@props(['role'])
{{-- UPDATE-01 W12: 3–4 step first-time tour per role. Skippable; once done/skipped never shown again
     (user pref `tour_<role>` server-side + localStorage for the shared child device). --}}
@php($steps = config('help.tours.'.$role, []))
@php($done = auth()->check() && $role !== 'kid' ? (bool) auth()->user()->pref('tour_'.$role) : false)
@if ($steps && ! $done)
<div x-data="{ i: 0, n: {{ count($steps) }}, open: false,
        init() { try { this.open = !localStorage.getItem('khota-tour-{{ $role }}'); } catch (e) { this.open = true; } },
        finish() { this.open = false; try { localStorage.setItem('khota-tour-{{ $role }}', '1'); } catch (e) {}
            @if ($role !== 'kid') fetch('{{ route('prefs.tour', $role) }}', { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '' } }).catch(() => {}); @endif } }"
     x-show="open" x-cloak class="fixed inset-0 z-[70] bg-black/50 flex items-end sm:items-center justify-center p-3" role="dialog" aria-modal="true" aria-label="جولة سريعة">
    <div class="bg-surface text-ink rounded-card w-full max-w-sm p-5 space-y-3 shadow-xl">
        @foreach ($steps as $k => [$t, $body])
            <div x-show="i === {{ $k }}" @if ($k) x-cloak @endif>
                <div class="text-sm text-muted">{{ ar($k + 1) }} من {{ ar(count($steps)) }}</div>
                <h2 class="text-xl font-bold mt-1">{{ $t }}</h2>
                <p class="text-base leading-7 mt-1">{{ $body }}</p>
            </div>
        @endforeach
        <div class="flex justify-center" aria-hidden="true">
            @foreach ($steps as $k => $s)<span class="w-2 h-2 rounded-full mx-1" :class="i === {{ $k }} ? 'bg-deep' : 'bg-pill-line'"></span>@endforeach
        </div>
        <div class="flex">
            <button type="button" class="min-h-[48px] px-4 rounded-btn text-muted text-base" x-on:click="finish()">تخطّي</button>
            <button type="button" class="min-h-[48px] flex-1 mr-2 rounded-btn bg-deep text-on-deep text-base font-bold" x-on:click="i < n - 1 ? i++ : finish()" x-text="i < n - 1 ? 'التالي' : 'يلا نبدأ'"></button>
        </div>
    </div>
</div>
@endif
