<div class="space-y-4">
    <div class="grid lg:grid-cols-2 gap-4">
        <x-card title="مكونات الدرجة والأوزان" sub="الوزن الفعلي = وزن المكوّن ÷ مجموع الأوزان المفعّلة">
            <div class="space-y-3">
                @foreach ($comps as $i => $c)
                    <div class="flex items-center" wire:key="cmp-{{ $c['id'] }}">
                        <label class="flex items-center flex-1"><input type="checkbox" wire:model.live="comps.{{ $i }}.active" class="w-5 h-5 ml-2"><input wire:model="comps.{{ $i }}.name_ar" class="flex-1 min-h-[40px] rounded-btn border border-pill-line px-2" aria-label="اسم المكوّن"></label>
                        <button type="button" wire:click="step({{ $i }}, -5)" aria-label="تقليل الوزن" class="w-[30px] h-[30px] border border-pill-line bg-surface rounded-lg mr-2">−</button>
                        <span class="w-16 text-center text-sm">وزن {{ ar((int) $c['weight']) }}</span>
                        <button type="button" wire:click="step({{ $i }}, 5)" aria-label="زيادة الوزن" class="w-[30px] h-[30px] border border-pill-line bg-surface rounded-lg">+</button>
                        <span class="w-14 text-left text-xs text-muted">{{ $c['active'] && $total ? \App\Support\Ar::pct($c['weight'] / $total * 100) : '—' }}</span>
                    </div>
                @endforeach
                @error('comps')<div class="text-sm text-red">{{ $message }}</div>@enderror
            </div>
        </x-card>
        <x-card title="مستويات التقدير" sub="الدرجة النهائية من ١٠٠">
            <div class="space-y-2">
                @foreach ($levels as $i => $l)
                    <div class="grid grid-cols-12 gap-2 items-center" wire:key="lv-{{ $i }}">
                        <span class="col-span-1 w-5 h-5 rounded" style="background: {{ $l['color'] }}"></span>
                        <input wire:model="levels.{{ $i }}.name_ar" class="col-span-4 min-h-[40px] rounded-btn border border-pill-line px-2" aria-label="المستوى">
                        <span class="col-span-1 text-xs text-muted text-center">من</span>
                        <input type="number" wire:model="levels.{{ $i }}.min_score" class="col-span-2 min-h-[40px] rounded-btn border border-pill-line px-2" aria-label="أقل درجة">
                        <input wire:model="levels.{{ $i }}.color" dir="ltr" class="col-span-3 min-h-[40px] rounded-btn border border-pill-line px-2" aria-label="اللون">
                        <button type="button" class="col-span-1 text-red" wire:click="removeLevel({{ $i }})" aria-label="حذف">✕</button>
                    </div>
                @endforeach
                <x-btn variant="outline" wire:click="addLevel">+ مستوى</x-btn>
            </div>
        </x-card>
    </div>
    <x-card title="المتوقع حسب السن" sub="الصفحات المتوقعة في الشهر — السن في آخر الشهر">
        <div class="space-y-2">
            @foreach ($bands as $i => $b)
                <div class="grid grid-cols-12 gap-2 items-center" wire:key="bd-{{ $i }}">
                    <input wire:model="bands.{{ $i }}.name" class="col-span-4 lg:col-span-3 min-h-[40px] rounded-btn border border-pill-line px-2" aria-label="اسم الفئة">
                    <input type="number" wire:model="bands.{{ $i }}.min_age" class="col-span-2 min-h-[40px] rounded-btn border border-pill-line px-2" aria-label="من سن" placeholder="من">
                    <input type="number" wire:model="bands.{{ $i }}.max_age" class="col-span-2 min-h-[40px] rounded-btn border border-pill-line px-2" aria-label="لسن" placeholder="لـ (فاضي = وأكبر)">
                    <input type="number" step="0.25" wire:model="bands.{{ $i }}.expected_pages_month" class="col-span-3 lg:col-span-2 min-h-[40px] rounded-btn border border-pill-line px-2" aria-label="صفحات في الشهر">
                    <span class="hidden lg:block lg:col-span-2 text-xs text-muted">صفحة / شهر</span>
                    <button type="button" class="col-span-1 text-red" wire:click="removeBand({{ $i }})" aria-label="حذف">✕</button>
                </div>
            @endforeach
            <x-btn variant="outline" wire:click="addBand">+ فئة سن</x-btn>
        </div>
    </x-card>
    <div class="flex items-center"><x-btn wire:click="save">حفظ اللائحة</x-btn><span class="text-xs text-muted mr-3">التقييمات المقفولة بتفضل زي ما هي.</span></div>
</div>
