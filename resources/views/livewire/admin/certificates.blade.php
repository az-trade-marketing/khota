<div class="space-y-4">
    <x-card title="أوسمة خُطى" sub="الاسم والوصف وشغّال ولا لأ — الوسام اللي يتقفل مش بيتاخد تاني (اللي اتاخد بيفضل)">
        @if (auth()->user()->isOwner())
            <div class="flex mb-3 [&>*]:m-1">
                <x-pill :on="$scope === 'group'" wire:click="$set('scope', 'group')">المجموعة دي بس</x-pill>
                <x-pill :on="$scope === 'platform'" wire:click="$set('scope', 'platform')">كل المجموعات (الافتراضي)</x-pill>
            </div>
        @endif
        <form wire:submit="saveMedals" class="grid md:grid-cols-2 gap-3">
            @foreach ($cat as $k => $base)
                <div class="flex items-start rounded-tile border border-line p-2 {{ ($m[$k]['enabled'] ?? true) ? '' : 'opacity-60' }}">
                    <x-medal :m="$base + ['key' => $k]" :size="56" :locked="! ($m[$k]['enabled'] ?? true)" class="ml-2 shrink-0" />
                    <div class="flex-1 space-y-1">
                        <input wire:model="m.{{ $k }}.name" aria-label="اسم الوسام" class="w-full min-h-[40px] rounded-btn border border-pill-line px-2 font-bold">
                        <input wire:model="m.{{ $k }}.desc" aria-label="الوصف" class="w-full min-h-[40px] rounded-btn border border-pill-line px-2 text-sm">
                        <label class="flex items-center text-sm min-h-[36px]"><input type="checkbox" wire:model.live="m.{{ $k }}.enabled" class="w-5 h-5 ml-2"> شغّال · وسام {{ config('medals.tiers')[$base['tier']]['name'] }}</label>
                    </div>
                </div>
            @endforeach
            <div class="md:col-span-2"><x-btn type="submit">احفظ الأوسمة</x-btn></div>
        </form>
    </x-card>
    <div class="grid lg:grid-cols-2 gap-4">
        <x-card title="اعمل شهادة بإيدك" sub="الشهادات بتطلع لوحدها لما الطفل يخلّص سورة أو جزء — دي لو محتاج تعمل واحدة">
            <div class="space-y-3">
                <div><div class="text-sm font-bold mb-1">الطفل</div><x-searchable-select wire:model.live="child" :options="$children" :nullable="false" placeholder="اختار الطفل" /></div>
                <div class="flex -m-1"><x-pill class="m-1" :on="$type === 'juz'" wire:click="$set('type', 'juz')">ختم جزء</x-pill><x-pill class="m-1" :on="$type === 'surah'" wire:click="$set('type', 'surah')">ختم سورة</x-pill></div>
                @if ($type === 'juz')
                    <select wire:model.live="juz" class="w-full min-h-[44px] rounded-btn border border-pill-line bg-surface px-3" aria-label="الجزء">@for ($j = 30; $j >= 1; $j--)<option value="{{ $j }}">الجزء {{ ar($j) }}</option>@endfor</select>
                @else
                    <select wire:model.live="surah" class="w-full min-h-[44px] rounded-btn border border-pill-line bg-surface px-3" aria-label="السورة">@foreach ($surahs as $n => $s)<option value="{{ $n }}">{{ ar($n) }}. {{ $s }}</option>@endforeach</select>
                @endif
                @if ($child)<x-btn class="w-full" wire:click="issue">اعمل الشهادة واطبعها</x-btn>@endif
            </div>
        </x-card>
        <x-card title="آخر الشهادات">
            @forelse ($recent as $r)
                <div class="flex items-center border-t border-line py-2 first:border-0 text-sm {{ $r->revoked_at ? 'opacity-50' : '' }}">
                    <span class="flex-1"><b>{{ $r->cname }}</b> — {{ $r->achievement }}<span class="block text-xs text-muted" dir="ltr" style="text-align: right">{{ $r->code }} · {{ $r->issued_by ? 'بإيد' : 'تلقائي' }}</span></span>
                    @unless ($r->revoked_at)
                        <a class="text-accent font-bold min-h-[40px] px-2 flex items-center" target="_blank" href="{{ route('app.certificate.pdf', [$r->child_id, $r->id]) }}">اطبع</a>
                        <span x-data="{ c: false }"><button type="button" x-show="!c" x-on:click="c = true" class="min-h-[40px] px-2 text-red">الغيها</button><button type="button" x-show="c" x-cloak wire:click="revoke({{ $r->id }})" class="min-h-[40px] px-2 text-red font-bold">متأكد؟</button></span>
                    @else<span class="text-red text-xs">ملغية</span>@endunless
                </div>
            @empty
                <p class="text-sm text-muted">لسه مفيش شهادات.</p>
            @endforelse
        </x-card>
    </div>
</div>
