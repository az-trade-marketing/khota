<div class="space-y-4">
    <select wire:model.live="log" class="min-h-[44px] rounded-btn border border-pill-line bg-surface px-3" aria-label="النوع">
        <option value="">كل الأنواع</option>@foreach ($logs as $l)<option value="{{ $l }}">{{ $l }}</option>@endforeach
    </select>
    <x-table>
        <thead class="bg-paper text-muted"><tr><th class="text-right p-3">الوقت</th><th class="text-right p-3">مين</th><th class="text-right p-3">النوع</th><th class="text-right p-3">الحدث</th><th class="text-right p-3">التفاصيل</th></tr></thead>
        <tbody>
        @foreach ($rows as $a)
            <tr class="border-t border-line align-top">
                <td class="p-3 whitespace-nowrap text-muted">{{ \App\Support\Ar::date($a->created_at) }} {{ \App\Support\Ar::time($a->created_at) }}</td>
                <td class="p-3">{{ $a->causer?->name ?? 'النظام' }}</td>
                <td class="p-3" dir="ltr" style="text-align: right">{{ $a->log_name }}</td>
                <td class="p-3" dir="ltr" style="text-align: right">{{ $a->description }} {{ $a->subject_type ? '· '.class_basename($a->subject_type).'#'.$a->subject_id : '' }}</td>
                <td class="p-3 text-xs text-muted max-w-md break-words" dir="ltr" style="text-align: right">{{ \Illuminate\Support\Str::limit(json_encode($a->properties, JSON_UNESCAPED_UNICODE), 300) }}</td>
            </tr>
        @endforeach
        </tbody>
    </x-table>
    {{ $rows->links() }}
</div>
