<div class="space-y-4">
    <div class="flex items-center"><input type="date" wire:model.live="date" class="min-h-[44px] rounded-btn border border-pill-line bg-surface px-3" aria-label="التاريخ">
    <x-btn variant="ghost" class="mr-2" :href="route('admin.export', ['list' => 'attendance', 'period' => substr($date, 0, 7)])">تصدير Excel للشهر</x-btn></div>
    <x-table>
        <thead class="bg-paper text-muted"><tr><th class="text-right p-3">المجموعة الفرعية</th><th class="text-right p-3">المحفظ</th><th class="text-right p-3">الأطفال</th>
            @foreach (\App\Models\Attendance::STATUSES as $l)<th class="text-right p-3">{{ $l }}</th>@endforeach<th class="p-3"></th></tr></thead>
        <tbody>
        @foreach ($hs as $h)
            @php($s = ($stats[$h->id] ?? collect())->pluck('n', 'status'))
            <tr class="border-t border-line">
                <td class="p-3 font-bold">{{ $h->name }}</td><td class="p-3">{{ $h->teacher?->name }}</td><td class="p-3">{{ ar($h->children_count) }}</td>
                @foreach (array_keys(\App\Models\Attendance::STATUSES) as $k)<td class="p-3">{{ ar((int) ($s[$k] ?? 0)) }}</td>@endforeach
                <td class="p-3 text-left"><x-btn variant="ghost" :href="route('attendance.sheet', [$h, 'date' => $date])">فتح الكشف</x-btn></td>
            </tr>
        @endforeach
        </tbody>
    </x-table>
</div>
