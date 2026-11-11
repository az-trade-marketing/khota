<div class="space-y-4">
    @if ($rows->isEmpty())<div class="bg-surface rounded-card p-4 text-sm text-muted">لم تُضف تلاوات بعد.</div>@endif
    @if ($rows->isNotEmpty())
    <x-table>
        <thead class="bg-paper text-muted"><tr><th class="text-right p-3">القارئ</th><th class="text-right p-3">النوع</th><th class="text-right p-3">الآيات</th><th class="text-right p-3">تعليم الكلمات</th><th class="text-right p-3">التحقق</th><th class="text-right p-3">الحجم</th><th class="text-right p-3">المصدر</th><th class="p-3"></th></tr></thead>
        <tbody>
        @foreach ($rows as $r)
            <tr class="border-t border-line {{ $r->active ? '' : 'opacity-60' }}">
                <td class="p-3 font-bold">{{ $r->name_ar }} @if ($r->is_default)<span class="text-xs bg-mint text-accent rounded-full px-2">الافتراضي</span>@endif</td>
                <td class="p-3">{{ \App\Models\Reciter::STYLES[$r->style] ?? $r->style }}</td>
                <td class="p-3">{{ ar($r->ayat_available) }} / ٦٢٣٦</td>
                <td class="p-3">{{ $r->has_word_timings ? 'أيوه' : 'بدون تعليم الكلمات' }}</td>
                <td class="p-3 whitespace-nowrap">
                    <span class="font-bold {{ $r->verified_pct >= 100 ? 'text-green' : 'text-gold-ink' }}">{{ $r->verified_pct >= 100 ? 'سليمة ١٠٠٪' : 'جاري التجهيز '.\App\Support\Ar::num($r->verified_pct, 0).'٪' }}</span>
                    <div class="text-xs text-muted">{{ $r->verified_at ? 'آخر فحص '.\App\Support\Ar::date($r->verified_at).' '.\App\Support\Ar::time($r->verified_at) : 'لسه متفحصتش' }}</div>
                    @if ($r->broken)<div class="text-xs text-red" dir="ltr" style="text-align: right">{{ implode(' · ', array_slice(array_keys($r->broken), 0, 8)) }}</div>@endif
                </td>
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
    <x-card title="أخطاء التشغيل عند المستخدمين (آخر ١٤ يوم)" sub="بعد ٣ محاولات وتغيير الجودة">
        @forelse ($errors as $e)
            <div class="text-sm border-t border-line py-1.5 first:border-0" dir="ltr" style="text-align: right">{{ $e->reciter }} · {{ $e->surah_no }}:{{ $e->ayah_no }} · {{ $e->quality }} · {{ $e->code }} — ×{{ $e->n }}</div>
        @empty
            <div class="text-sm text-muted">مفيش أخطاء ✓</div>
        @endforelse
        <div class="text-xs text-muted mt-2">الفحص الكامل بيشتغل كل يوم ٤:٤٠ الفجر وبعد كل استيراد: <span dir="ltr">php artisan quran:audio-verify --repair</span></div>
    </x-card>
    <p class="text-xs text-muted">التلاوات: EveryAyah.com · توقيت الكلمات: quran-align (Collin Fair) — CC BY 4.0. كل مستخدم يقدر يختار القارئ اللي يحبه من المشغل.</p>
</div>
