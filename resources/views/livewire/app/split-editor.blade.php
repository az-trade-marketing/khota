<div class="space-y-3">
    <a href="{{ route('app.map', [$child, 'filter' => 'all', 's' => $surah]) }}" class="text-sm text-accent font-bold">→ رجوع لخريطة السور</a>
    <div class="bg-surface rounded-t-2xl rounded-b-card border border-line p-4 space-y-3">
        <div class="w-10 h-1.5 bg-line rounded-full mx-auto -mt-1"></div>
        <h1 class="text-lg font-bold">{{ $ayah ? 'قسّم الآية '.ar($ayah) : 'قسّم آية' }} <span class="text-sm text-muted font-normal">· سورة {{ $name }}</span></h1>

        <div>
            <div class="text-xs text-muted mb-1.5">اختار الآية @if ($longAyat)— الآيات الطويلة متعلّمة بالأخضر@endif</div>
            <div class="flex items-center">
                <input type="number" min="1" max="{{ $ayat }}" value="{{ $ayah ?: '' }}" placeholder="رقم الآية" aria-label="رقم الآية"
                       class="w-28 min-h-[44px] rounded-btn border border-pill-line px-3" x-on:change="$wire.choose(+$event.target.value)">
                <div class="flex flex-wrap mr-2 -m-[3px]">
                    @foreach (array_unique(array_merge($longAyat, $splitAyat)) as $a)
                        <x-pill class="m-[3px] {{ in_array($a, $longAyat, true) && $ayah !== $a ? '!border-green' : '' }}" :on="$ayah === $a" wire:click="choose({{ $a }})">{{ ar($a) }}{{ in_array($a, $splitAyat, true) ? ' ✂' : '' }}</x-pill>
                    @endforeach
                </div>
            </div>
        </div>

        @if ($ayah && $words)
            <div x-data="{
                    cuts: @entangle('cuts'), n: {{ count($words) }}, min: {{ $minPart }},
                    has(w) { return this.cuts.indexOf(w) !== -1 },
                    toggle(w) { if (this.has(w)) { this.cuts = this.cuts.filter(x => x !== w) } else { this.cuts = this.cuts.concat([w]).sort((a, b) => a - b) } },
                    part(w) { let p = 0; for (const c of this.cuts) { if (w > c) p++ } return p },
                    sizes() { const b = [0].concat(this.cuts, [this.n]); const out = []; for (let i = 1; i < b.length; i++) out.push(b[i] - b[i - 1]); return out },
                    valid() { return this.sizes().every(s => s >= this.min) },
                 }">
                <div class="font-quran text-[22px] leading-[2.3] text-quran" dir="rtl">
                    @foreach ($words as $i => $w)
                        <span class="inline rounded px-0.5" :class="part({{ $w->word_no }}) % 2 ? 'bg-gold-soft' : 'bg-mint'">{{ $w->text }}</span>@if ($i < count($words) - 1)<button type="button"
                            class="inline-block align-middle w-7 h-9 mx-0 relative" x-on:click="toggle({{ $w->word_no }})"
                            :aria-label="has({{ $w->word_no }}) ? 'شيل القطع بعد كلمة {{ $w->word_no }}' : 'اقطع بعد كلمة {{ $w->word_no }}'"
                            :aria-pressed="has({{ $w->word_no }})"><span class="absolute top-1 bottom-1 left-1/2 w-[3px] -ml-[1.5px] rounded"
                            :class="has({{ $w->word_no }}) ? 'bg-gold' : 'bg-transparent'"></span><span x-show="has({{ $w->word_no }})" x-cloak class="absolute -top-2 left-0 right-0 text-center text-[11px] font-sans">✂</span></button>@endif
                    @endforeach
                </div>
                <div class="flex flex-wrap mt-2 -m-[3px] text-xs">
                    <template x-for="(s, i) in sizes()" :key="i">
                        <span class="m-[3px] rounded-full px-2 py-0.5 font-bold" :class="i % 2 ? 'bg-gold-soft text-gold-ink' : 'bg-mint text-accent'" x-text="'جزء ' + window.khotaDigits(i + 1) + ' · ' + window.khotaDigits(s) + ' كلمة'"></span>
                    </template>
                </div>
                <div x-show="!valid()" class="text-xs text-red mt-1">كل جزء لازم يبقى {{ ar($minPart) }} كلمات على الأقل.</div>
                @if ($error)<div class="text-xs text-red mt-1" role="alert">{{ $error }}</div>@endif
                <div class="flex flex-wrap mt-3 -m-1">
                    <x-btn variant="outline" class="m-1" wire:click="suggest">تقسيم مقترح</x-btn>
                    <x-btn variant="danger" class="m-1" x-on:click="cuts = []">امسح التقسيم</x-btn>
                    <x-btn class="m-1 flex-1" wire:click="save" x-bind:disabled="!valid()">حفظ</x-btn>
                </div>
                <p class="text-xs text-muted mt-2 leading-5">اضغط في المسافة بعد أي كلمة عشان تقطع أو تشيل القطع. كل جزء بيبقى مقطع لوحده في الخريطة والتسميع وليه قوة حفظ لوحده. التقسيم ده خاص بـ{{ $child->name }} بس.</p>
            </div>
        @endif
    </div>
</div>
