<div class="space-y-4">
    @if ($rows->isEmpty())<div class="bg-white rounded-card p-4 text-sm text-muted">لم تُضف تلاوات بعد.</div>@endif
    @if ($rows->isNotEmpty())
    <x-table>
        <thead class="bg-paper text-muted"><tr><th class="text-right p-3">القارئ</th><th class="text-right p-3">النوع</th><th class="text-right p-3">الآيات</th><th class="text-right p-3">تعليم الكلمات</th><th class="text-right p-3">الحجم</th><th class="text-right p-3">المصدر</th><th class="p-3"></th></tr></thead>
        <tbody>
        @foreach ($rows as $r)
            <tr class="border-t border-line {{ $r->active ? '' : 'opacity-60' }}">
                <td class="p-3 font-bold">{{ $r->name_ar }} @if ($r->is_default)<span class="text-xs bg-mint text-deep rounded-full px-2">الافتراضي</span>@endif</td>
                <td class="p-3">{{ \App\Models\Reciter::STYLES[$r->style] ?? $r->style }}</td>
                <td class="p-3">{{ ar($r->ayat_available) }} / ٦٢٣٦</td>
                <td class="p-3">{{ $r->has_word_timings ? 'أيوه' : 'بدون تعليم الكلمات' }}</td>
                <td class="p-3">{{ \App\Support\Ar::num($r->bytes / 1048576, 0) }} ميجا</td>
                <td class="p-3 text-xs" dir="ltr" style="text-align: right">{{ $r->source_url }}</td>
                <td class="p-3 text-left whitespace-nowrap">
                    @unless ($r->is_default)<x-btn variant="ghost" wire:click="makeDefault({{ $r->id }})">خليه الافتراضي</x-btn>@endunless
                    <x-btn variant="ghost" wire:click="toggle({{ $r->id }})">{{ $r->active ? 'إيقاف' : 'تفعيل' }}</x-btn>
                    <x-btn variant="ghost" wire:click="$set('report', {{ $r->id }})">تقرير الاستيراد</x-btn>
                </td>
            </tr>
        @endforeach
        </tbody>
    </x-table>
    @endif
    @if ($pending)
        <x-card title="قرّاء لسه بيتجهزوا">
            @foreach ($pending as $p)<div class="text-sm border-t border-line py-2 first:border-0"><b>{{ $p['name'] }}</b> · {{ $p['status'] }} <span class="text-xs text-muted" dir="ltr">({{ $p['folder'] }})</span></div>@endforeach
        </x-card>
    @endif
    @if ($show)
        <x-card :title="'تقرير استيراد '.$show->name_ar">
            <pre class="text-xs whitespace-pre-wrap" dir="ltr" style="text-align: left">{{ json_encode($show->import_report, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) }}</pre>
        </x-card>
    @endif
    <p class="text-xs text-muted">التلاوات: EveryAyah.com · توقيت الكلمات: quran-align (Collin Fair) — CC BY 4.0. كل مستخدم يقدر يختار القارئ اللي يحبه من المشغل.</p>
</div>
