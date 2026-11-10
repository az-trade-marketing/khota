<div class="space-y-4">
    @if ($setupNeeded && auth()->user()->can('settings.manage'))
        <x-card title="ابدأ تجهيز الدار">
            <ol class="list-decimal pr-5 text-sm leading-8">
                <li><a class="text-green font-bold" href="{{ route('admin.settings') }}">اسم الدار واللوجو والتليفون</a></li>
                <li><a class="text-green font-bold" href="{{ route('admin.teachers') }}">ضيف المحفظين</a></li>
                <li><a class="text-green font-bold" href="{{ route('admin.halaqat') }}">اعمل الحلقات</a></li>
                <li><a class="text-green font-bold" href="{{ route('admin.children') }}">ضيف الأطفال (أو ارفع ملف Excel)</a></li>
            </ol>
        </x-card>
    @endif
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        @foreach ($counts as $label => $n)
            <div class="bg-white rounded-tile border border-line p-4">
                <div class="text-2xl font-bold">{{ ar($n) }}</div>
                <div class="text-sm text-muted">{{ $label }}</div>
            </div>
        @endforeach
    </div>
</div>
