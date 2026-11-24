@php($gb = fn ($b) => \App\Support\Ar::num(round($b / 1073741824, 1)))
@php($mb = fn ($b) => \App\Support\Ar::num(round($b / 1048576, 1)))
<div class="space-y-4">
    <div class="grid gap-3 sm:grid-cols-3">
        <div class="bg-surface rounded-card border border-line p-4 sm:col-span-1">
            <div class="text-sm text-muted">مساحة السيرفر</div>
            <div class="text-2xl font-bold {{ $disk['pct'] >= $alert ? 'text-red' : '' }}">{{ \App\Support\Ar::num($disk['pct']) }}٪</div>
            <div class="h-2 bg-track rounded mt-2 overflow-hidden"><div class="h-2 {{ $disk['pct'] >= $alert ? 'bg-red' : 'bg-green' }}" style="width: {{ min(100, $disk['pct']) }}%"></div></div>
            <div class="text-xs text-muted mt-2">مستخدم {{ $gb($disk['used']) }} من {{ $gb($disk['total']) }} جيجا · فاضي {{ $gb($disk['free']) }} جيجا · تنبيه عند {{ ar($alert) }}٪</div>
        </div>
        <div class="bg-surface rounded-card border border-line p-4"><div class="text-sm text-muted">مكتبة التلاوات</div><div class="text-2xl font-bold">{{ $gb($audio) }} جيجا</div></div>
        <div class="bg-surface rounded-card border border-line p-4"><div class="text-sm text-muted">تسجيلات البيت (كل المجموعات)</div><div class="text-2xl font-bold">{{ $mb($recs) }} ميجا</div></div>
    </div>

    {{-- UPDATE-09 W5: how big is each download (exact bytes of the files we serve) + the server audio cache --}}
    <div class="bg-surface rounded-card border border-line p-4" data-audio-sizes>
        <h2 class="font-bold mb-2">مساحة التلاوات لكل قارئ (اللي بيتحمّل على الموبايل)</h2>
        <div class="overflow-x-auto"><table class="w-full text-sm">
            <thead class="text-muted"><tr><th class="text-right p-2">القارئ</th><th class="text-right p-2">المصحف كله</th><th class="text-right p-2">جزء عمّ</th><th class="text-right p-2">جزء تبارك</th><th class="text-right p-2">الملك</th><th class="text-right p-2">البقرة</th></tr></thead>
            <tbody>
            @foreach ($reciters as $r)
                <tr class="border-t border-line">
                    <td class="p-2 font-bold">{{ $r->name_ar }}</td>
                    @foreach (['quran|0', 'juz|30', 'juz|29', 'surah|67', 'surah|2'] as $k)
                        @php($v = $sizes[$k][$r->slug] ?? null)
                        <td class="p-2 whitespace-nowrap">@if ($v){{ \App\Services\Audio\AudioSizes::mb($v[1]) }} <span class="text-muted text-xs">(خفيف {{ \App\Services\Audio\AudioSizes::mb($v[0]) }})</span>@else — @endif</td>
                    @endforeach
                </tr>
            @endforeach
            </tbody>
        </table></div>
        <p class="text-xs text-muted mt-2">عادي = ٦٤ ك.ب/ث، خفيف = ٣٢ ك.ب/ث (وضع خفيف / توفير البيانات). القياس بيتعمل كل أسبوع (khota:audio-sizes).</p>
    </div>
    <div class="bg-surface rounded-card border border-line p-4" data-audio-cache>
        <h2 class="font-bold mb-2">كاش التلاوة المتصلة على السيرفر</h2>
        <div class="grid sm:grid-cols-4 gap-3 text-sm">
            <div><div class="text-muted">الحجم</div><div class="text-xl font-bold">{{ $mb($cache['bytes']) }} م.ب</div><div class="text-xs text-muted">من {{ ar($cacheCap) }} م.ب</div></div>
            <div><div class="text-muted">عدد المقاطع</div><div class="text-xl font-bold">{{ ar($cache['files']) }}</div></div>
            <div><div class="text-muted">آخر ٧ أيام</div><div class="text-xl font-bold">{{ ar($cacheHits['hit']) }} / {{ ar($cacheHits['hit'] + $cacheHits['miss']) }}</div><div class="text-xs text-muted">اتلقى جاهز / كل الطلبات</div></div>
            <div><div class="text-muted">آخر تنضيف</div><div class="font-bold">{{ $cacheLast ? \Illuminate\Support\Carbon::parse($cacheLast['at'])->format('Y-m-d H:i') : '—' }}</div>@if ($cacheLast)<div class="text-xs text-muted">قديم {{ ar($cacheLast['aged']) }} · زيادة {{ ar($cacheLast['evicted']) }}</div>@endif</div>
        </div>
        <form wire:submit="saveCap" class="flex items-end mt-3 flex-wrap">
            <label class="text-sm ml-2 mb-2">الحد الأقصى (م.ب)<input type="number" min="256" max="51200" wire:model="cacheCap" class="block mt-1 h-11 w-32 rounded-btn border border-line px-2 bg-surface"></label>
            <button class="h-11 px-4 rounded-btn bg-deep text-on-deep font-bold mb-2">احفظ</button>
            <span class="text-xs text-muted mr-3 mb-3">لما يعدّي الحد بيتشال الأقدم استخدامًا (LRU)، وكل ليلة بيتشال اللي ماتسمعش ٧ أيام.</span>
        </form>
        @if ($upstream)
            <p class="text-xs text-muted mt-2">فحص جودات أقل عند المصدر ({{ \Illuminate\Support\Carbon::parse($upstream['at'])->format('Y-m-d') }}):
                @foreach ($upstream['folders'] as $slug => $fs){{ $slug }}: {{ collect($fs)->filter(fn ($x) => $x['exists'])->keys()->implode('، ') ?: 'مفيش' }}. @endforeach</p>
        @endif
    </div>

    <x-table>
        <thead class="bg-paper text-muted"><tr><th class="text-right p-3">المجموعة</th><th class="text-right p-3">التسجيلات</th><th class="text-right p-3">المساحة</th><th class="text-right p-3">نشيط ٧ أيام</th><th class="text-right p-3">نشيط ٣٠ يوم</th><th class="text-right p-3">الأطفال</th></tr></thead>
        <tbody>
        @foreach ($groups as $g)
            @php($pct = $g['quota'] ? round($g['storage'] / $g['quota'] * 100) : 0)
            <tr class="border-t border-line" wire:key="u-{{ $g['id'] }}">
                <td class="p-3 font-bold">{{ \App\Models\Group::WORDS[$g['type']]['icon'] ?? '' }} {{ $g['name'] }}@if ($g['status'] !== 'active') <span class="text-xs text-red">(موقوفة)</span>@endif</td>
                <td class="p-3">{{ ar($g['recordings']) }}</td>
                <td class="p-3 {{ $pct >= 80 ? 'text-red font-bold' : '' }}">{{ $mb($g['storage']) }} م.ب / {{ $gb($g['quota']) }} ج.ب ({{ ar($pct) }}٪)</td>
                <td class="p-3">{{ ar($g['active7']) }} / {{ ar($g['members']) }}</td>
                <td class="p-3">{{ ar($g['active30']) }} / {{ ar($g['members']) }}</td>
                <td class="p-3">{{ ar($g['children']) }}</td>
            </tr>
        @endforeach
        </tbody>
    </x-table>

    <div class="bg-surface rounded-card border border-line p-4">
        <div class="text-sm font-bold mb-2">الطلبات على السيرفر (آخر ٧ أيام)</div>
        @php($max = max(1, max($requests)))
        <div class="flex items-end h-28 space-x-2" role="img" aria-label="عدد الطلبات في اليوم">
            @foreach ($requests as $d => $n)
                <div class="flex-1 flex flex-col items-center justify-end h-full">
                    <span class="text-[10px] text-muted">{{ \App\Support\Ar::num($n) }}</span>
                    <div class="w-full bg-accent rounded-t" style="height: {{ max(2, round($n / $max * 80)) }}px"></div>
                    <span class="text-[10px] text-muted mt-1" dir="ltr">{{ substr($d, 0, 6) }}</span>
                </div>
            @endforeach
        </div>
    </div>
    <div class="bg-surface rounded-card border border-line p-4">
        <div class="text-sm font-bold mb-2">المصحف العام (من غير تسجيل) — آخر ٧ أيام</div>
        <x-table>
            <thead class="bg-paper text-muted"><tr><th class="text-right p-2">اليوم</th><th class="text-right p-2">زيارات</th><th class="text-right p-2">ملفات تلاوة</th><th class="text-right p-2">جيجا</th></tr></thead>
            <tbody>
            @foreach ($public as $d => $u)
                <tr class="border-t border-line"><td class="p-2" dir="ltr" style="text-align: right">{{ $d }}</td><td class="p-2">{{ ar($u['visits']) }}</td><td class="p-2">{{ ar($u['audio']) }}</td><td class="p-2">{{ \App\Support\Ar::num($u['gb']) }}</td></tr>
            @endforeach
            </tbody>
        </x-table>
    </div>
    <div class="bg-surface rounded-card border border-line p-4">
        <div class="text-sm font-bold mb-2">التذكير — آخر ٧ أيام · أجهزة مفعّلة: {{ ar($reminders['devices']) }}</div>
        <x-table>
            <thead class="bg-paper text-muted"><tr><th class="text-right p-2">اليوم</th><th class="text-right p-2">اتبعت</th><th class="text-right p-2">اتفتح</th></tr></thead>
            <tbody>
            @foreach ($reminders['days'] as $d => $r)
                <tr class="border-t border-line"><td class="p-2" dir="ltr" style="text-align: right">{{ $d }}</td><td class="p-2">{{ ar($r['sent']) }}</td><td class="p-2">{{ ar($r['clicked']) }}</td></tr>
            @endforeach
            </tbody>
        </x-table>
    </div>
</div>
