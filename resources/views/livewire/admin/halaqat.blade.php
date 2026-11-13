<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between">
        <x-search placeholder="ابحث باسم المجموعة الفرعية" />
        <div class="flex mt-2 lg:mt-0"><x-btn variant="ghost" :href="route('admin.export', ['list' => 'halaqat'])">تصدير Excel</x-btn>@can('halaqat.manage')<x-btn wire:click="create" class="mr-2">+ مجموعة فرعية جديدة</x-btn>@endcan</div>
    </div>
    <x-table>
        <thead class="bg-paper text-muted"><tr>
            <th class="text-right p-3"><button wire:click="sortBy('name')">المجموعة الفرعية</button></th><th class="text-right p-3">المحفظ</th>
            <th class="text-right p-3">المواعيد</th><th class="text-right p-3">النوع</th><th class="text-right p-3"><button wire:click="sortBy('children_count')">الأطفال</button></th><th class="p-3"></th>
        </tr></thead>
        <tbody>
        @forelse ($rows as $h)
            <tr class="border-t border-line {{ $h->active ? '' : 'opacity-60' }}" wire:key="h-{{ $h->id }}">
                <td class="p-3 font-bold">{{ $h->name }} @unless ($h->active)<span class="text-xs text-muted">(موقوفة)</span>@endunless</td>
                <td class="p-3">{{ $h->teacher?->name ?? '—' }}</td>
                <td class="p-3">{{ collect($h->scheduleDays())->map(fn ($d) => \App\Livewire\Admin\Halaqat::DAYS[$d] ?? '')->implode('، ') }} {{ isset($h->schedule['time']) ? '· '.\App\Support\Ar::digits($h->schedule['time']) : '' }}</td>
                <td class="p-3">{{ \App\Models\Halaqa::GENDERS[$h->gender] ?? '' }}</td>
                <td class="p-3">{{ ar($h->children_count) }}</td>
                <td class="p-3 text-left">@can('halaqat.manage')<x-btn variant="ghost" wire:click="edit({{ $h->id }})">تعديل</x-btn>@endcan</td>
            </tr>
        @empty
            <tr><td colspan="6" class="p-6 text-center text-muted">مفيش مجموعات فرعية لسه.</td></tr>
        @endforelse
        </tbody>
    </x-table>
    {{ $rows->links() }}

    <x-modal show="showForm" :title="$editing ? 'تعديل المجموعة الفرعية' : 'مجموعة فرعية جديدة'">
        <form wire:submit="save" class="space-y-4">
            <x-input label="اسم المجموعة الفرعية" model="f.name" />
            <div>
                <div class="text-sm font-bold mb-1">المحفظ</div>
                <x-searchable-select wire:model="f.teacher_id" :options="$teachers" placeholder="اختار المحفظ" />
            </div>
            <div>
                <div class="text-sm font-bold mb-1">مسؤولين كمان (محفظين أو أولياء أمور)</div>
                <div class="max-h-40 overflow-y-auto border border-line rounded-btn p-2 space-y-1">
                    @foreach ($members as $id => $n)
                        <label class="flex items-center min-h-[40px] text-sm"><input type="checkbox" value="{{ $id }}" wire:model="f.resp" class="w-5 h-5 ml-2">{{ $n }}</label>
                    @endforeach
                </div>
                <div class="text-xs text-muted mt-1">كل مسؤول بيشوف أطفال المجموعة دي ويقدر يسمّع ويحدد خططهم وأهدافهم.</div>
            </div>
            <div>
                <div class="text-sm font-bold mb-1">أيام المجموعة</div>
                <div class="flex flex-wrap -m-1">
                    @foreach (\App\Livewire\Admin\Halaqat::DAYS as $d => $l)
                        <label class="m-1 min-h-[40px] px-3 rounded-full border border-pill-line flex items-center text-sm"><input type="checkbox" value="{{ $d }}" wire:model="f.days" class="ml-1.5 w-4 h-4">{{ $l }}</label>
                    @endforeach
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <x-input type="time" label="الساعة" model="f.time" />
                <x-input type="number" label="المدة (دقيقة)" model="f.duration" />
            </div>
            <div class="grid grid-cols-2 gap-3 items-end">
                <div>
                    <label class="block text-sm font-bold mb-1" for="g">النوع</label>
                    <select id="g" wire:model="f.gender" class="w-full min-h-[44px] rounded-btn border border-pill-line bg-surface px-3">
                        @foreach (\App\Models\Halaqa::GENDERS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
                    </select>
                </div>
                <label class="flex items-center min-h-[44px]"><input type="checkbox" wire:model="f.active" class="w-5 h-5 ml-2"> شغالة</label>
            </div>
            <x-btn type="submit" class="w-full">حفظ</x-btn>
        </form>
    </x-modal>
</div>
