<div class="space-y-3">
    <h1 class="text-xl font-bold">تسجيلات البيت — مستنية مراجعة</h1>
    @forelse ($rows as $r)
        <a href="{{ route('app.tasmee', [$r->child, 'surah' => $r->surah_no, 'from' => $r->ayah_from, 'to' => $r->ayah_to, 'recording' => $r->id, 'kind' => 'near_review']) }}"
           class="flex items-center bg-surface rounded-card p-3 border border-line">
            <span class="w-12 h-12 rounded-full bg-gold text-on-gold flex items-center justify-center font-bold ml-3">{{ $r->child->initial() }}</span>
            <span class="flex-1 min-w-0"><span class="block font-bold">{{ $r->child->name }}</span>
                <span class="block text-xs text-muted">{{ app(\App\Services\Quran\QuranRepo::class)->name($r->surah_no) }} {{ ar($r->ayah_from) }}–{{ ar($r->ayah_to) }} · {{ \App\Support\Ar::date($r->created_at) }} @if ($r->duration)· {{ ar(intdiv($r->duration, 60)) }}:{{ ar(str_pad((string) ($r->duration % 60), 2, '0', STR_PAD_LEFT)) }}@endif</span></span>
            <span class="text-sm font-bold text-accent">راجع ←</span>
        </a>
    @empty
        <div class="bg-surface rounded-card p-4 text-base text-muted">مفيش تسجيلات مستنية ✓ — أول ما ولي أمر يرفع تسجيل من البيت هيظهر هنا.</div>
    @endforelse
</div>
