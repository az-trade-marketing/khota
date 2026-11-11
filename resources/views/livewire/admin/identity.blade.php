<div class="grid lg:grid-cols-2 gap-4">
    <x-card title="هوية البرنامج" sub="بتظهر في الهيدر وصفحة الدخول والتطبيق على الموبايل والـ PDF والتقرير الأسبوعي">
        <form wire:submit="save" class="space-y-3">
            <x-input label="اسم البرنامج بالعربي" model="nameAr" />
            <x-input label="الاسم باللاتيني" model="nameEn" ltr />
            <div><label class="block text-sm font-bold mb-1" for="pc">اللون الأساسي (للأيقونات)</label>
                <div class="flex items-center"><input id="pc" type="color" wire:model.live="primary" class="w-14 h-11 rounded-btn border border-pill-line"><input wire:model.live="primary" dir="ltr" class="mr-2 flex-1 min-h-[44px] rounded-btn border border-pill-line px-3"></div>
                <x-field-error name="primary" /></div>
            <div><div class="text-sm font-bold mb-1">الشعار (SVG أو PNG ٥١٢ بكسل أو أكبر)</div>
                <input type="file" wire:model="logo" accept=".svg,image/svg+xml,image/png" class="block text-sm"><x-field-error name="logo" />
                <div class="text-xs text-muted mt-1">بنعمل منه لوحده: أيقونة المتصفح ١٦ و٣٢، أيقونة آيفون ١٨٠، وأيقونات التطبيق ١٩٢ و٥١٢ (والمقصوصة بخلفية اللون الأساسي).</div></div>
            <x-btn type="submit" wire:loading.attr="disabled">حفظ</x-btn>
        </form>
    </x-card>
    <x-card title="المعاينة">
        <div class="flex items-center p-4 rounded-card" style="background: {{ $primary }}">
            @if (\App\Services\Brand::logo())<img src="{{ \App\Services\Brand::logo() }}" alt="" class="w-12 h-12 ml-3">@endif
            <span class="text-2xl font-bold text-white">{{ $nameAr }}</span><span class="text-white opacity-80 mr-2">· {{ $settings->get('dar_name') }}</span>
        </div>
        <div class="flex items-end mt-4">
            @foreach (['icon-192', 'icon-maskable-512', 'apple-touch-icon', 'favicon-32'] as $i)<img src="{{ \App\Services\Brand::icon($i) }}" alt="{{ $i }}" class="ml-3 rounded" style="width: {{ $i === 'favicon-32' ? 32 : 72 }}px">@endforeach
        </div>
        @if (\App\Services\Brand::logo())<x-btn variant="danger" class="mt-4" wire:click="removeLogo">امسح الشعار (يرجع الاسم المكتوب)</x-btn>@endif
        <p class="text-xs text-muted mt-3">سطر «تصميم وتنفيذ AZ» وسطر الدعاء ثابتين ومبيتغيروش من هنا.</p>
    </x-card>
</div>
