<div class="space-y-3">
    <p class="text-sm text-muted">البنود اللي بتظهر للطفل في «طاعاتي». الصلاة بتتحسب من سن ٧. الطفل بيعلّم وولي الأمر بيأكد. النص الاختياري لأي بند لازم يبقى له مصدر ومراجع (السيستم مبيكتبش نصوص دينية).</p>
    @foreach ($rows as $i => $r)
        <div class="bg-surface rounded-card border border-line p-3 grid grid-cols-2 lg:grid-cols-6 gap-2 items-end" wire:key="dr-{{ $i }}">
            <x-input class="col-span-2" label="الاسم" model="rows.{{ $i }}.name_ar" />
            <div><label class="block text-xs font-bold mb-1">النوع</label><select wire:model="rows.{{ $i }}.category" class="w-full min-h-[44px] rounded-btn border border-pill-line bg-surface px-2">@foreach (\App\Livewire\Admin\Deeds::CATS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
            <div><label class="block text-xs font-bold mb-1">طريقة التعليم</label><select wire:model="rows.{{ $i }}.kind" class="w-full min-h-[44px] rounded-btn border border-pill-line bg-surface px-2"><option value="check">عملتها</option><option value="prayer">في وقتها / متأخر / فاتت</option></select></div>
            <div><label class="block text-xs font-bold mb-1">الأيقونة</label><select wire:model="rows.{{ $i }}.icon" class="w-full min-h-[44px] rounded-btn border border-pill-line bg-surface px-2">@foreach (\App\Livewire\Admin\Deeds::ICONS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
            <x-input type="number" label="النقط" model="rows.{{ $i }}.points" />
            <x-input type="number" label="من سن" model="rows.{{ $i }}.min_age" />
            <div class="col-span-2 lg:col-span-3"><div class="text-xs font-bold mb-1">الأيام (فاضي = كل يوم)</div><div class="flex flex-wrap -m-0.5">
                @foreach ([6 => 'سبت', 0 => 'حد', 1 => 'اتنين', 2 => 'تلات', 3 => 'أربع', 4 => 'خميس', 5 => 'جمعة'] as $d => $l)<label class="m-0.5 text-xs flex items-center border border-line rounded-full px-2 min-h-[32px]"><input type="checkbox" value="{{ $d }}" wire:model="rows.{{ $i }}.days_list" class="ml-1">{{ $l }}</label>@endforeach
            </div></div>
            <label class="flex items-center text-sm min-h-[44px]"><input type="checkbox" wire:model="rows.{{ $i }}.active" class="w-5 h-5 ml-2"> شغال</label>
            <label class="flex items-center text-sm min-h-[44px]"><input type="checkbox" wire:model="rows.{{ $i }}.linked_plan" class="w-5 h-5 ml-2"> مربوط بخطة الحفظ</label>
            <details class="col-span-2 lg:col-span-6 text-sm"><summary class="cursor-pointer text-muted min-h-[32px]">نص اختياري (بمصدر ومراجع)</summary>
                <div class="grid lg:grid-cols-3 gap-2 mt-2"><x-input label="النص" model="rows.{{ $i }}.note" /><x-input label="المصدر" model="rows.{{ $i }}.note_source" /><x-input label="راجعه" model="rows.{{ $i }}.note_reviewer" /></div>
                <x-field-error :name="'rows.'.$i.'.note'" /></details>
        </div>
    @endforeach
    <div class="flex"><x-btn variant="outline" wire:click="add">+ بند جديد</x-btn><x-btn class="mr-2" wire:click="save">حفظ</x-btn></div>
</div>
