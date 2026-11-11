<div class="space-y-4">
    <div class="flex items-center"><label class="text-sm font-bold ml-2" for="pm">الشهر</label>
        <input id="pm" type="month" wire:model.live="period" class="min-h-[44px] rounded-btn border border-pill-line px-3 bg-surface">
        <x-btn variant="ghost" class="mr-2" :href="route('admin.export', ['list' => 'adjusted', 'period' => $period])">تصدير Excel</x-btn></div>
    <x-card title="مين بيعدّل الدرجات" sub="متوسط الفرق موجب = تعديل لفوق">
        <x-table>
            <thead class="bg-paper text-muted"><tr><th class="text-right p-3">الاسم</th><th class="text-right p-3">الصفة</th><th class="text-right p-3">عدد التسميع</th><th class="text-right p-3">المعدّل</th><th class="text-right p-3">النسبة</th><th class="text-right p-3">متوسط الفرق</th></tr></thead>
            <tbody>
            @forelse ($summary as $s)
                <tr class="border-t border-line">
                    <td class="p-3 font-bold">{{ $users[$s->recorded_by] ?? '—' }}</td>
                    <td class="p-3">{{ ['teacher' => 'محفظ', 'parent' => 'ولي أمر', 'admin' => 'إدارة'][$s->role_context] ?? $s->role_context }}</td>
                    <td class="p-3">{{ ar((int) $s->total) }}</td>
                    <td class="p-3">{{ ar((int) $s->adjusted) }}</td>
                    <td class="p-3">{{ \App\Support\Ar::pct($s->total ? $s->adjusted / $s->total * 100 : 0) }}</td>
                    <td class="p-3 font-bold {{ ($s->avg_delta ?? 0) > 0.75 ? 'text-red' : '' }}" dir="ltr" style="text-align: right">{{ $s->avg_delta !== null ? (($s->avg_delta > 0 ? '+' : '').\App\Support\Ar::num($s->avg_delta)) : '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="p-6 text-center text-muted">مفيش تسميع في الشهر ده.</td></tr>
            @endforelse
            </tbody>
        </x-table>
    </x-card>
    <x-card title="التسميعات المعدّلة">
        <x-table>
            <thead class="bg-paper text-muted"><tr><th class="text-right p-3">التاريخ</th><th class="text-right p-3">الطفل</th><th class="text-right p-3">السورة</th><th class="text-right p-3">آلي → نهائي</th><th class="text-right p-3">السبب</th><th class="text-right p-3">مين</th></tr></thead>
            <tbody>
            @foreach ($rows as $r)
                <tr class="border-t border-line">
                    <td class="p-3 text-muted">{{ \App\Support\Ar::date($r->recorded_at) }}</td>
                    <td class="p-3">{{ $r->child?->name }}</td>
                    <td class="p-3">{{ app(\App\Services\Quran\QuranRepo::class)->name($r->surah_no) }} {{ ar($r->ayah_from) }}–{{ ar($r->ayah_to) }}</td>
                    <td class="p-3">{{ \App\Support\Ar::num($r->auto_score) }} → <strong>{{ \App\Support\Ar::num($r->final_score) }}</strong> <x-adjusted-tag /></td>
                    <td class="p-3">{{ $r->adjust_reason }} {{ $r->adjust_note }}</td>
                    <td class="p-3">{{ $r->recorder?->name }}</td>
                </tr>
            @endforeach
            </tbody>
        </x-table>
        <div class="mt-3">{{ $rows->links() }}</div>
    </x-card>
</div>
