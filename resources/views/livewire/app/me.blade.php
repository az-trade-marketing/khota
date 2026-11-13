<div class="space-y-3">
    <div class="flex items-center justify-between">
        <h1 class="text-xl font-bold">حسابي</h1>
        <a href="{{ route('password.change') }}" class="text-sm font-bold text-accent min-h-[48px] flex items-center">كلمة السر</a>
    </div>

    <div class="bg-surface rounded-card border border-line p-4 space-y-3">
        <div class="flex items-end justify-between">
            <div><div class="text-sm text-muted">حافظ لحد دلوقتي</div><div class="text-2xl font-bold">{{ ar($done) }} <span class="text-sm text-muted font-normal">آية من {{ ar($all) }}</span></div></div>
            <div class="text-xl font-bold text-green">{{ \App\Support\Ar::num($all ? round($done / $all * 100, 1) : 0) }}٪</div>
        </div>
        <div class="h-3 bg-track rounded overflow-hidden"><div class="h-3 bg-green" style="width: {{ $all ? max(1, round($done / $all * 100)) : 0 }}%"></div></div>
        <div class="grid grid-cols-4 gap-1.5 text-center">
            @foreach (['strong' => ['bg-green', 'متين'], 'review' => ['bg-gold', 'محتاجة مراجعة'], 'weak' => ['bg-red', 'بدأ ينساها'], 'none' => ['bg-sand', 'لسه']] as $k => [$bg, $l])
                <div class="bg-paper rounded-tile py-2"><span class="inline-block w-2.5 h-2.5 rounded-sm {{ $bg }}"></span><div class="font-bold">{{ ar($counts[$k]) }}</div><div class="text-[11px] text-muted">{{ $l }}</div></div>
            @endforeach
        </div>
    </div>

    <div class="grid grid-cols-2 gap-2">
        @foreach ([['app.plan', 'خطة النهارده'], ['app.tasmee', 'سمّع لنفسك'], ['app.mushaf', 'المصحف'], ['app.deeds', 'طاعاتي'], ['app.map', 'خريطة السور'], ['app.prior', 'رصيدي السابق']] as [$r, $l])
            <a href="{{ route($r, $c) }}" class="min-h-[56px] rounded-btn bg-surface border border-line flex items-center justify-center font-bold">{{ $l }}</a>
        @endforeach
        <a href="{{ route('app.plan.setup', $c->id) }}" wire:navigate class="flex items-center justify-center text-center col-span-2 min-h-[56px] rounded-btn bg-deep text-on-deep font-bold">حدد هدفك</a>
    </div>

    <details class="bg-surface rounded-card border border-line p-4">
        <summary class="font-bold min-h-[44px] flex items-center cursor-pointer">التقدّم بالأجزاء</summary>
        <div class="space-y-1.5 pt-2">
            @for ($j = 1; $j <= 30; $j++)
                @php($n = (int) ($juz[$j] ?? 0)) @php($t = (int) ($totals[$j] ?? 1))
                <div class="flex items-center text-xs"><span class="w-14 flex-shrink-0">الجزء {{ ar($j) }}</span>
                    <div class="flex-1 h-2 bg-track rounded overflow-hidden mx-2"><div class="h-2 bg-green" style="width: {{ round($n / $t * 100) }}%"></div></div>
                    <span class="w-10 text-left">{{ ar(round($n / $t * 100)) }}٪</span></div>
            @endfor
        </div>
    </details>

    <div class="bg-surface rounded-card border border-line p-4 flex items-center justify-between">
        <div><div class="font-bold">شكل البستان</div><div class="text-xs text-muted">شجرة لكل سورة بدل الأشرطة — للي بيحبها.</div></div>
        <div class="flex items-center">
            @if ($garden)<a href="{{ route('kid.enter', $c) }}" class="min-h-[48px] px-3 rounded-btn bg-mint text-accent font-bold flex items-center ml-2">افتح البستان</a>@endif
            <button type="button" wire:click="toggleGarden" class="min-h-[48px] px-4 rounded-full font-bold border-[1.5px] {{ $garden ? 'bg-deep border-deep text-on-deep' : 'border-pill-line' }}" aria-pressed="{{ $garden ? 'true' : 'false' }}">{{ $garden ? 'شغال' : 'مقفول' }}</button>
        </div>
    </div>

    @if ($member)
        {{-- UPDATE-04 W4: a member's own record is PRIVATE by default; he decides per group --}}
        <div class="bg-surface rounded-card border border-line p-4 space-y-2">
            <div class="font-bold">اعرض حفظي في المجموعة</div>
            <div class="text-xs text-muted leading-5">ملفك خاص بيك. لو فتحته لمجموعة، مسؤولها والمحفظين فيها هيشوفوا خريطتك وتسميعك وهدفك.</div>
            @foreach ($myGroups as $g)
                @php($on = in_array($g->id, $shared, true))
                <div class="flex items-center justify-between min-h-[48px]" wire:key="sh-{{ $g->id }}">
                    <span class="text-sm">{{ \App\Models\Group::WORDS[$g->type]['icon'] ?? '' }} {{ $g->name }}</span>
                    <button type="button" role="switch" aria-checked="{{ $on ? 'true' : 'false' }}" aria-label="اعرض حفظي في {{ $g->name }}" wire:click="share({{ $g->id }})"
                        class="min-h-[44px] px-4 rounded-full font-bold border-[1.5px] {{ $on ? 'bg-deep border-deep text-on-deep' : 'border-pill-line' }}">{{ $on ? 'ظاهر' : 'خاص' }}</button>
                </div>
            @endforeach
        </div>
    @else
    <div class="bg-surface rounded-card border border-line p-4 space-y-2">
            <div class="font-bold">مجموعات ومحفظين</div>
            @forelse ($groups as $g)
                <div class="flex items-center justify-between text-sm" x-data="{ c: false }" wire:key="mg-{{ $g->id }}">
                    <span>{{ \App\Models\Group::WORDS[$g->type]['icon'] ?? '' }} {{ $g->name }}</span>
                    <button type="button" x-show="!c" x-on:click="c = true" class="min-h-[44px] text-red font-bold">اخرج</button>
                    <button type="button" x-show="c" x-cloak wire:click="leave({{ $g->id }})" class="min-h-[44px] px-3 rounded-btn bg-red text-white font-bold">متأكد؟</button>
                </div>
            @empty
                <div class="text-sm text-muted">لوحدك دلوقتي. لو محفظ أو مسجد بعتلك لينك، حطه هنا وحفظك كله هيفضل معاك.</div>
            @endforelse
            <form wire:submit="join" class="flex"><input wire:model="link" placeholder="لينك الانضمام" dir="ltr" class="flex-1 min-h-[48px] rounded-btn border border-pill-line px-2 text-sm">
                <button class="mr-2 min-h-[48px] px-4 rounded-btn bg-deep text-on-deep font-bold">انضم</button></form>
            <x-field-error name="link" />
        </div>
    @endif

    <div class="bg-surface rounded-card border border-line p-4 space-y-2">
        <div class="font-bold">بياناتي</div>
        <a href="{{ route('me.export') }}" class="flex min-h-[48px] items-center justify-center rounded-btn border-[1.5px] border-accent text-accent font-bold">نزّل كل بياناتي</a>
        @if ($member)
        @elseif (! $confirmDelete)
            <button type="button" wire:click="$set('confirmDelete', true)" class="w-full min-h-[48px] text-red font-bold">امسح حسابي</button>
        @else
            <div class="bg-red-soft rounded-btn p-3 space-y-2">
                <p class="text-sm leading-6">هيتمسح حسابك وكل حفظك وتسميعك نهائي — مفيش رجوع. نزّل بياناتك الأول لو عايزها.</p>
                <input type="password" wire:model="password" placeholder="كلمة السر للتأكيد" dir="ltr" class="w-full min-h-[48px] rounded-btn border border-pill-line px-3">
                <x-field-error name="password" />
                <div class="flex"><button type="button" wire:click="deleteAccount" class="flex-1 min-h-[48px] rounded-btn bg-red text-white font-bold">امسح نهائي</button>
                    <button type="button" wire:click="$set('confirmDelete', false)" class="mr-2 min-h-[48px] px-4 rounded-btn border border-pill-line font-bold">إلغاء</button></div>
            </div>
        @endif
    </div>
</div>
