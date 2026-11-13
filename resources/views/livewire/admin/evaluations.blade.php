@php($pLabel = fn ($p) => \App\Support\Ar::MONTHS[(int) substr($p, 5, 2) - 1].' '.\App\Support\Ar::digits(substr($p, 0, 4)))
<div class="space-y-4">
    <div class="flex flex-wrap items-center -m-1">
        <select wire:model.live="period" class="m-1 min-h-[44px] rounded-btn border border-pill-line bg-surface px-3" aria-label="الشهر">
            @foreach ($periods->push($period)->unique()->sortDesc() as $p)<option value="{{ $p }}">{{ $pLabel($p) }}</option>@endforeach
        </select>
        <select wire:model.live="halaqa" class="m-1 min-h-[44px] rounded-btn border border-pill-line bg-surface px-3" aria-label="المجموعة الفرعية">
            <option value="">كل المجموعات الفرعية</option><option value="none">مع الأسرة</option>@foreach ($halaqat as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach
        </select>
        @can('evaluations.manage')
            <x-btn class="m-1" wire:click="calculate" wire:loading.attr="disabled">احسب / أعد الحساب</x-btn>
            <x-btn class="m-1" variant="outline" wire:click="lockAll">اقفل الشهر</x-btn>
        @endcan
        @if (Route::has('admin.evaluations.pdf'))<x-btn class="m-1" variant="outline" :href="route('admin.evaluations.pdf', ['period' => $period, 'halaqa' => $halaqa])">تقرير المجموعة الفرعية PDF</x-btn>@endif
        @if (Route::has('admin.export'))<x-btn class="m-1" variant="ghost" :href="route('admin.export', ['list' => 'evaluations', 'period' => $period])">Excel</x-btn>@endif
    </div>
    <x-table>
        <thead class="bg-paper text-muted"><tr>
            <th class="text-right p-3">الطفل</th><th class="text-right p-3">المجموعة الفرعية</th>
            @foreach ($comps as $k => $n)<th class="text-right p-3 whitespace-nowrap">{{ $n }}</th>@endforeach
            <th class="text-right p-3">النهائي</th><th class="text-right p-3">السن/المجموعة الفرعية/المجموعة</th><th class="p-3"></th>
        </tr></thead>
        <tbody>
        @forelse ($rows as $e)
            <tr class="border-t border-line" wire:key="ev-{{ $e->id }}">
                <td class="p-3 font-bold whitespace-nowrap">{{ $e->child?->name }}</td>
                <td class="p-3 whitespace-nowrap">{{ $e->child?->halaqa?->name ?? 'مع الأسرة' }}</td>
                @foreach ($comps as $k => $n)<td class="p-3">{{ isset($e->components[$k]) ? ar((int) round($e->components[$k])) : '—' }}</td>@endforeach
                <td class="p-3 whitespace-nowrap"><span class="inline-block text-white rounded-full px-2 py-0.5 font-bold" style="background: {{ $e->level_color }}">{{ ar($e->final_score) }} · {{ $e->level }}</span></td>
                <td class="p-3 whitespace-nowrap text-muted">{{ collect([$e->percentile_age, $e->percentile_halaqa, $e->percentile_dar])->map(fn ($p) => $p === null ? '—' : \App\Support\Ar::pct($p))->implode(' / ') }}</td>
                <td class="p-3 text-left whitespace-nowrap">
                    @can('evaluations.manage')
                        <x-btn variant="ghost" wire:click="editComment({{ $e->id }})">{{ $e->teacher_comment ? 'تعديل الكلمة' : 'كلمة' }}</x-btn>
                        <x-btn variant="ghost" wire:click="toggleLock({{ $e->id }})">{{ $e->locked_at ? '🔒 مقفول' : 'اقفل' }}</x-btn>
                    @endcan
                    @if (Route::has('admin.children.pdf'))<x-btn variant="ghost" :href="route('admin.children.pdf', [$e->child_id, 'period' => $e->period])">PDF</x-btn>@endif
                </td>
            </tr>
        @empty
            <tr><td colspan="9" class="p-6 text-center text-muted">مفيش تقييمات للشهر ده — اضغط «احسب».</td></tr>
        @endforelse
        </tbody>
    </x-table>
    {{ $rows->links() }}
    <x-modal show="showComment" title="كلمة المحفظ / الإدارة">
        <form wire:submit="saveComment" class="space-y-3">
            <textarea wire:model="comment" rows="4" maxlength="1000" class="w-full rounded-btn border border-pill-line px-3 py-2" aria-label="الكلمة"></textarea>
            <x-btn type="submit" class="w-full">حفظ</x-btn>
        </form>
    </x-modal>
</div>
