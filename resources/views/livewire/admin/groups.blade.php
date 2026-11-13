<div class="space-y-4">
    <p class="text-sm text-muted leading-6">كل مجموعة (أسرة / مسجد / دار) ليها مسؤول بيتحكم في كل حاجة جواها. المنصة مجانية بالكامل — مفيش اشتراكات ولا مدفوعات.</p>

    @if ($requests->isNotEmpty())
        <div class="bg-gold-soft rounded-card border border-line p-4 space-y-3">
            <h2 class="font-bold text-[16px]">طلبات مجموعات جديدة ({{ ar($requests->count()) }})</h2>
            @foreach ($requests as $q)
                <div class="bg-surface rounded-btn p-3 space-y-2" wire:key="rq-{{ $q->id }}">
                    <div class="font-bold">{{ \App\Models\Group::WORDS[$q->type]['icon'] ?? '' }} {{ $q->name }} <span class="text-xs text-muted font-normal">· {{ \App\Models\Group::TYPES[$q->type] ?? '' }}@if ($q->area) · {{ $q->area }}@endif @if ($q->expected_children) · حوالي {{ ar($q->expected_children) }} طفل@endif · {{ \App\Support\Ar::date(\Illuminate\Support\Carbon::parse($q->created_at)) }}</span></div>
                    <div class="text-sm">المسؤول: {{ $q->manager_name }} · <span dir="ltr">{{ \App\Support\Ar::digits($q->manager_mobile) }}</span></div>
                    <div class="flex flex-wrap items-start -m-1">
                        <x-btn class="m-1" wire:click="approve({{ $q->id }})">وافق وابعت لينك للمسؤول</x-btn>
                        <div class="m-1 flex-1 min-w-[220px]">
                            <div class="flex"><input wire:model="rejectReason.{{ $q->id }}" placeholder="سبب الرفض" class="flex-1 min-h-[48px] rounded-btn border border-pill-line px-2 text-sm">
                                <x-btn variant="danger" class="mr-2" wire:click="reject({{ $q->id }})">ارفض</x-btn></div>
                            <x-field-error :name="'rejectReason.'.$q->id" />
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
    @if ($replyWa)
        <a href="{{ $replyWa }}" target="_blank" rel="noopener" class="flex items-center justify-center min-h-[48px] rounded-btn bg-green text-white font-bold">ابعت الرد للي طلب على واتساب</a>
    @endif

    <div class="grid gap-3 lg:grid-cols-2">
        @foreach ($groups as $g)
            @php($s = $stats[$g->id])
            <div class="bg-surface rounded-card border border-line p-4 space-y-2" wire:key="grp-{{ $g->id }}">
                <div class="flex items-start justify-between">
                    <div>
                        <div class="font-bold text-[16px]">{{ \App\Models\Group::WORDS[$g->type]['icon'] ?? '' }} {{ $g->name }}</div>
                        <div class="text-xs text-muted">{{ $g->typeLabel() }}@if ($g->area) · {{ $g->area }}@endif · المسؤول: {{ implode('، ', $s['managers']) ?: '—' }}</div>
                    </div>
                    <div class="flex flex-wrap justify-end -m-0.5">
                        @if ($g->protected)<span class="m-0.5 text-[11px] font-bold rounded-full px-2 py-0.5 bg-mint text-accent">محمية</span>@endif
                        @if ($g->status !== 'active')<span class="m-0.5 text-[11px] font-bold rounded-full px-2 py-0.5 bg-red text-white">موقوفة</span>@endif
                    </div>
                </div>
                <div class="grid grid-cols-3 gap-2 text-center">
                    <div class="bg-paper rounded-tile py-2"><div class="font-bold">{{ ar($s['members']) }}</div><div class="text-[11px] text-muted">عضو</div></div>
                    <div class="bg-paper rounded-tile py-2"><div class="font-bold">{{ ar($s['children']) }}</div><div class="text-[11px] text-muted">طفل</div></div>
                    <div class="bg-paper rounded-tile py-2"><div class="font-bold">{{ \App\Support\Ar::num(round($s['storage'] / 1048576, 1)) }} م.ب</div><div class="text-[11px] text-muted">من {{ \App\Support\Ar::num(round($g->storage_quota_mb / 1024, 1)) }} ج.ب</div></div>
                </div>
                <div class="flex flex-wrap -m-1">
                    <x-btn class="m-1" :href="route('admin.owner.group', $g->id)">افتح (الأعضاء والأطفال والخصائص)</x-btn>
                    <form method="POST" action="{{ route('group.switch') }}" class="m-1">@csrf<input type="hidden" name="group_id" value="{{ $g->id }}"><input type="hidden" name="to" value="admin">
                        <x-btn type="submit" variant="outline" :disabled="$g->status !== 'active'">ادخل المجموعة كمالك</x-btn></form>
                    <x-btn variant="ghost" class="m-1" wire:click="edit({{ $g->id }})">تعديل</x-btn>
                    <x-btn variant="ghost" class="m-1" wire:click="$set('open', {{ $open === $g->id ? 'null' : $g->id }})">لسه ما دخلوش</x-btn>
                    <span x-data="{ c: false }" class="m-1">
                        <x-btn variant="ghost" x-show="!c" x-on:click="c = true">{{ $g->status === 'active' ? 'إيقاف' : 'تشغيل' }}</x-btn>
                        <x-btn variant="danger" x-show="c" x-cloak wire:click="toggleStatus({{ $g->id }})">متأكد؟</x-btn>
                    </span>
                </div>
                @if ($open === $g->id)
                    <div class="border-t border-line pt-2 text-sm space-y-1">
                        @forelse ($pending as $p)
                            <div class="flex items-center justify-between">
                                <span>{{ $p->name }} <span class="text-xs text-muted">· الباسورد المؤقت {{ $p->temp_password_expires_at?->isPast() ? 'خلص' : 'لحد '.\App\Support\Ar::date($p->temp_password_expires_at) }}</span></span>
                                <x-btn variant="ghost" wire:click="reissue({{ $p->id }})">لينك دخول جديد</x-btn>
                            </div>
                        @empty
                            <div class="text-muted">كل الأعضاء دخلوا وغيّروا الباسورد ✓</div>
                        @endforelse
                    </div>
                @endif
                @if ($editing === $g->id)
                    <form wire:submit="saveEdit" class="border-t border-line pt-3 grid gap-2 sm:grid-cols-2">
                        <x-input label="الاسم" model="e.name" />
                        <x-input label="المنطقة" model="e.area" />
                        <div><div class="text-sm font-bold mb-1">النوع</div>
                            <select wire:model="e.type" class="w-full min-h-[44px] rounded-btn border border-pill-line bg-surface px-2">
                                @foreach (\App\Models\Group::TYPES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
                            </select></div>
                        <x-input label="مساحة التسجيلات (جيجا)" model="e.quota" inputmode="decimal" ltr />
                        <div class="sm:col-span-2 flex"><x-btn type="submit">حفظ</x-btn><x-btn variant="ghost" class="mr-2" wire:click="$set('editing', null)">إلغاء</x-btn></div>
                    </form>
                @endif
            </div>
        @endforeach
    </div>

    <form wire:submit="create" class="bg-surface rounded-card border border-line p-4 space-y-3">
        <h2 class="font-bold text-[16px]">مجموعة جديدة</h2>
        <div class="flex flex-wrap -m-1">
            @foreach (collect(\App\Models\Group::TYPES)->only(\App\Models\Group::GROUP_TYPES) as $k => $l)
                <x-pill class="m-1" :on="$f['type'] === $k" wire:click="$set('f.type', '{{ $k }}')">{{ \App\Models\Group::WORDS[$k]['icon'] }} {{ $l }}</x-pill>
            @endforeach
        </div>
        <div class="grid gap-2 sm:grid-cols-2">
            <x-input label="اسم المجموعة" model="f.name" />
            <x-input label="المنطقة (اختياري)" model="f.area" />
            <x-input label="اسم المسؤول" model="f.manager_name" />
            <x-input label="موبايل المسؤول" model="f.manager_mobile" inputmode="tel" ltr />
        </div>
        <x-btn type="submit">اعمل المجموعة وابعت لينك للمسؤول</x-btn>
    </form>
    <x-invite-result :r="$inviteResult" />
</div>
