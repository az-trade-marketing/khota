<div class="grid lg:grid-cols-2 gap-4">
    <x-card title="اعمل شهادة">
        <div class="space-y-3">
            <div><div class="text-sm font-bold mb-1">الطفل</div><x-searchable-select wire:model.live="child" :options="$children" :nullable="false" placeholder="اختار الطفل" /></div>
            <div class="flex -m-1"><x-pill class="m-1" :on="$type === 'juz'" wire:click="$set('type', 'juz')">ختم جزء</x-pill><x-pill class="m-1" :on="$type === 'surah'" wire:click="$set('type', 'surah')">ختم سورة</x-pill></div>
            @if ($type === 'juz')
                <select wire:model.live="juz" class="w-full min-h-[44px] rounded-btn border border-pill-line bg-surface px-3" aria-label="الجزء">@for ($j = 30; $j >= 1; $j--)<option value="{{ $j }}">الجزء {{ ar($j) }}</option>@endfor</select>
            @else
                <select wire:model.live="surah" class="w-full min-h-[44px] rounded-btn border border-pill-line bg-surface px-3" aria-label="السورة">@foreach ($surahs as $n => $s)<option value="{{ $n }}">{{ ar($n) }} · {{ $s }}</option>@endforeach</select>
            @endif
            <div class="flex items-end"><x-input class="flex-1" label="عنوان الشهادة (بيتحفظ للدار)" model="title" /><x-btn variant="outline" class="mr-2" wire:click="saveTitle">حفظ</x-btn></div>
            @if ($child)
                <x-btn :href="route('admin.certificates.pdf', ['child' => $child, 'what' => $what])" class="w-full" target="_blank">اطبع الشهادة: {{ $what }}</x-btn>
            @endif
        </div>
    </x-card>
    <x-card title="أطفال ختموا سور" sub="عدد السور اللي اتحفظت كاملة">
        @forelse ($sugg as $s)
            <div class="flex items-center border-t border-line py-2 first:border-0 text-sm">
                <span class="flex-1 font-bold">{{ $s['name'] }}</span><span class="text-muted ml-3">{{ ar($s['count']) }} سورة</span>
                @if ($s['juz30'])<span class="text-xs bg-mint text-accent rounded-full px-2 py-0.5 ml-2">ختم جزء عمّ</span>@endif
                <x-btn variant="ghost" wire:click="$set('child', {{ $s['id'] }})">اختار</x-btn>
            </div>
        @empty
            <div class="text-sm text-muted">لسه محدش ختم سورة كاملة.</div>
        @endforelse
    </x-card>
</div>
