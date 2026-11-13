<div class="space-y-4">
    <div class="flex flex-wrap items-center -m-1">
        <div class="m-1 flex-1 min-w-[220px]"><x-search placeholder="ابحث بالاسم أو الكود" /></div>
        <select wire:model.live="halaqa" class="m-1 min-h-[44px] rounded-btn border border-pill-line bg-surface px-3" aria-label="المجموعة الفرعية">
            <option value="">كل المجموعات الفرعية</option><option value="none">من غير مجموعة فرعية (مع الأسرة)</option>
            @foreach ($halaqat as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach
        </select>
        <select wire:model.live="status" class="m-1 min-h-[44px] rounded-btn border border-pill-line bg-surface px-3" aria-label="الحالة">
            <option value="active">المنتظمين</option><option value="paused">متوقف مؤقتًا</option><option value="left">ترك الدار</option><option value="all">الكل</option>
        </select>
        @can('children.manage')
            <x-btn class="m-1" wire:click="create">+ طفل جديد</x-btn>
            <x-btn class="m-1" variant="outline" wire:click="$set('showImport', true)">استيراد من Excel</x-btn>
        @endcan
        <x-btn class="m-1" variant="ghost" :href="route('admin.export', ['list' => 'children'])">تصدير Excel</x-btn>
    </div>
    <x-table>
        <thead class="bg-paper text-muted"><tr>
            <th class="text-right p-3"><button wire:click="sortBy('code')">الكود</button></th>
            <th class="text-right p-3"><button wire:click="sortBy('name')">الاسم</button></th>
            <th class="text-right p-3"><button wire:click="sortBy('birth_date')">السن</button></th>
            <th class="text-right p-3">المجموعة الفرعية</th><th class="text-right p-3">ولي الأمر</th><th class="p-3"></th>
        </tr></thead>
        <tbody>
        @forelse ($rows as $c)
            <tr class="border-t border-line" wire:key="c-{{ $c->id }}">
                <td class="p-3 text-muted" dir="ltr" style="text-align: right">{{ $c->code }}</td>
                <td class="p-3 font-bold">{{ $c->name }}</td>
                <td class="p-3">{{ $c->ageAt() !== null ? \App\Support\Ar::years($c->ageAt()) : '—' }}</td>
                <td class="p-3">{{ $c->halaqa?->name ?? 'مع الأسرة' }}</td>
                <td class="p-3">{{ $c->guardians->pluck('name')->implode('، ') ?: '—' }}</td>
                <td class="p-3 text-left"><x-btn variant="ghost" :href="route('admin.children.show', $c)">فتح</x-btn></td>
            </tr>
        @empty
            <tr><td colspan="6" class="p-6 text-center text-muted">مفيش أطفال.</td></tr>
        @endforelse
        </tbody>
    </x-table>
    {{ $rows->links() }}

    <x-modal show="showForm" title="طفل جديد">
        <form wire:submit="save" class="space-y-4">
            <x-input label="اسم الطفل" model="f.name" />
            <div class="grid grid-cols-2 gap-3">
                <x-input type="date" label="تاريخ الميلاد" model="f.birth_date" />
                <div>
                    <label class="block text-sm font-bold mb-1" for="cg">النوع</label>
                    <select id="cg" wire:model="f.gender" class="w-full min-h-[44px] rounded-btn border border-pill-line bg-surface px-3"><option value="boy">ولد</option><option value="girl">بنت</option></select>
                </div>
            </div>
            <div><div class="text-sm font-bold mb-1">المجموعة الفرعية (سيبها فاضية لو بيحفظ مع أسرته بس)</div><x-searchable-select wire:model="f.halaqa_id" :options="$halaqat" placeholder="من غير مجموعة فرعية" /></div>
            <x-input type="date" label="تاريخ الانضمام" model="f.joined_at" />
            <x-btn type="submit" class="w-full">حفظ</x-btn>
        </form>
    </x-modal>

    <x-modal show="showImport" title="استيراد الأطفال من Excel">
        <div class="space-y-3 text-sm">
            <p class="leading-6">١) نزّل النموذج واملاه (السطر اللي بيبدأ بـ «(مثال)» بيتجاهل). ٢) ارفعه هنا. الأطفال الموجودين بنفس الاسم وتاريخ الميلاد مش هيتكرروا.</p>
            <x-btn variant="outline" :href="route('admin.children.template')">نزّل النموذج</x-btn>
            <form wire:submit="import" class="space-y-2">
                <input type="file" wire:model="file" accept=".xlsx,.xls" class="block">
                <x-field-error name="file" />
                <x-btn type="submit" wire:loading.attr="disabled">رفع واستيراد</x-btn>
            </form>
            @if ($importReport)
                <div class="bg-paper rounded-btn p-3 space-y-1">
                    <div>اتضاف: <strong>{{ ar($importReport['created']) }}</strong> · موجود قبل كده: {{ ar($importReport['skipped']) }}</div>
                    @foreach ($importReport['errors'] as $e)<div class="text-red">{{ $e }}</div>@endforeach
                    @if ($importReport['invites'])
                        <div class="font-bold mt-2">لينكات أولياء الأمور الجداد:</div>
                        @foreach ($importReport['invites'] as $inv)
                            <div class="flex items-center justify-between"><span>{{ $inv['name'] }}</span>@if ($inv['wa'])<a class="text-green font-bold" href="{{ $inv['wa'] }}" target="_blank" rel="noopener">واتساب</a>@endif</div>
                        @endforeach
                    @endif
                </div>
            @endif
        </div>
    </x-modal>
</div>
