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
