<div class="space-y-4">
    <div class="flex items-center">
        <span class="w-12 h-12 rounded-full bg-gold text-on-gold flex items-center justify-center font-bold text-xl ml-3">{{ $child->initial() }}</span>
        <div class="flex-1"><div class="text-lg font-bold">{{ $child->name }}</div><div class="text-sm text-muted"><span dir="ltr">{{ $child->code }}</span> · {{ $child->subtitle() }}</div></div>
        <x-btn variant="outline" :href="route('admin.children')">رجوع</x-btn>
    </div>

    <div class="grid lg:grid-cols-2 gap-4">
        <x-card title="البيانات الأساسية">
            <form wire:submit="save" class="space-y-3">
                <x-input label="الاسم" model="f.name" />
                <div class="grid grid-cols-2 gap-3">
                    <x-input type="date" label="تاريخ الميلاد" model="f.birth_date" />
                    <div><label class="block text-sm font-bold mb-1" for="sg">النوع</label>
                        <select id="sg" wire:model="f.gender" class="w-full min-h-[44px] rounded-btn border border-pill-line bg-surface px-3"><option value="boy">ولد</option><option value="girl">بنت</option></select></div>
                </div>
                <div><div class="text-sm font-bold mb-1">المجموعة الفرعية</div><x-searchable-select wire:model="f.halaqa_id" :options="$halaqat" placeholder="من غير مجموعة فرعية (مع الأسرة)" />
                    <div class="text-xs text-muted mt-1">نقل الطفل بيحتفظ بكل تاريخه، والمحفظ القديم بيفقد الوصول فورًا.</div></div>
                <div class="grid grid-cols-2 gap-3">
                    <x-input type="date" label="تاريخ الانضمام" model="f.joined_at" />
                    <div><label class="block text-sm font-bold mb-1" for="st">الحالة</label>
                        <select id="st" wire:model="f.status" class="w-full min-h-[44px] rounded-btn border border-pill-line bg-surface px-3">@foreach (\App\Models\Child::STATUSES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="block text-sm font-bold mb-1" for="pdir">اتجاه الحفظ</label>
                        <select id="pdir" wire:model="f.plan_direction" class="w-full min-h-[44px] rounded-btn border border-pill-line bg-surface px-3"><option value="">افتراضي الدار</option><option value="backward">من الناس للبقرة</option><option value="forward">من الفاتحة للأمام</option></select></div>
                    <x-input type="number" label="مراجعة قديمة يوميًا (فاضي = افتراضي)" model="f.far_review_daily" />
                </div>
                <div><label class="block text-sm font-bold mb-1" for="nt">ملاحظات</label><textarea id="nt" wire:model="f.notes" rows="2" class="w-full rounded-btn border border-pill-line px-3 py-2"></textarea></div>
                @can('children.manage')<x-btn type="submit">حفظ</x-btn>@endcan
            </form>
        </x-card>

        <div class="space-y-4">
            <x-card title="أولياء الأمور" sub="«وضع الأسرة» = ولي الأمر يقدر يسمّع ويقسّم ويحدد الأهداف">
                <div class="space-y-2">
                    @forelse ($guardians as $gu)
                        <div class="flex items-center border border-line rounded-btn p-2" wire:key="gu-{{ $gu->id }}">
                            <div class="flex-1"><div class="font-bold">{{ $gu->name }} @if ($gu->pivot->is_primary)<span class="text-xs text-muted">(أساسي)</span>@endif</div>
                                <div class="text-xs text-muted" dir="ltr" style="text-align: right">{{ \App\Support\Ar::digits($gu->mobile) }}</div></div>
                            @can('guardians.manage')
                                <button type="button" wire:click="toggleFamilyTeacher({{ $gu->id }})" class="min-h-[36px] px-3 rounded-full text-xs font-bold border-[1.5px] {{ $gu->pivot->family_teacher ? 'bg-deep border-deep text-on-deep' : 'border-pill-line' }}" aria-pressed="{{ $gu->pivot->family_teacher ? 'true' : 'false' }}">وضع الأسرة</button>
                                <button type="button" wire:click="unlink({{ $gu->id }})" class="mr-2 text-red text-sm min-h-[36px] px-2">فك الربط</button>
                            @endcan
                        </div>
                    @empty
                        <div class="text-sm text-muted">مفيش ولي أمر مربوط.</div>
                    @endforelse
                </div>
                @can('guardians.manage')
                <form wire:submit="addGuardian" class="mt-4 space-y-3 border-t border-line pt-3">
                    <div class="flex -m-1">
                        <x-pill class="m-1" :on="$g['mode'] === 'existing'" wire:click="$set('g.mode', 'existing')">ولي أمر مسجل</x-pill>
                        <x-pill class="m-1" :on="$g['mode'] === 'new'" wire:click="$set('g.mode', 'new')">ولي أمر جديد</x-pill>
                    </div>
                    @if ($g['mode'] === 'existing')
                        <x-searchable-select wire:model="g.user_id" :options="$parents" placeholder="اختار ولي الأمر" :nullable="false" />
                        <x-field-error name="g.user_id" />
                    @else
                        <x-input label="الاسم" model="g.name" />
                        <x-input label="الموبايل" model="g.mobile" ltr inputmode="tel" />
                    @endif
                    <div class="grid grid-cols-2 gap-3 items-end">
                        <div><label class="block text-sm font-bold mb-1" for="rel">صلة القرابة</label>
                            <select id="rel" wire:model="g.relation" class="w-full min-h-[44px] rounded-btn border border-pill-line bg-surface px-3"><option value="father">أب</option><option value="mother">أم</option><option value="guardian">ولي أمر</option><option value="other">أخرى</option></select></div>
                        <label class="flex items-center min-h-[44px] text-sm"><input type="checkbox" wire:model="g.family_teacher" class="w-5 h-5 ml-2"> هو المحفظ في البيت</label>
                    </div>
                    <x-btn type="submit" variant="outline">ربط</x-btn>
                </form>
                @endcan
            </x-card>

            @can('children.manage')
            <x-card title="رمز دخول الطفل (PIN)" sub="لجهاز مشترك: الطفل يدخل بالكود + ٤ أرقام">
                @if ($newPin)
                    <div class="bg-gold-soft rounded-btn p-3 text-center"><div class="text-sm">الرمز الجديد (بيظهر مرة واحدة):</div><div class="text-3xl font-bold tracking-widest" dir="ltr">{{ \App\Support\Ar::digits($newPin) }}</div><div class="text-xs text-muted mt-1">الكود: <span dir="ltr">{{ $child->code }}</span></div></div>
                @endif
                <div class="mt-2 flex items-center space-x-reverse space-x-2">
                    <x-btn variant="outline" wire:click="makePin">{{ $child->child_pin_hash ? 'رمز جديد' : 'اعمل رمز' }}</x-btn>
                    @if ($child->child_pin_hash)<x-btn variant="danger" wire:click="clearPin">إلغاء الرمز</x-btn>@endif
                </div>
            </x-card>
            @endcan

            @can('children.data_export')
            <x-card title="بيانات الطفل (الخصوصية)">
                <div class="flex flex-wrap -m-1">
                    <x-btn class="m-1" variant="outline" :href="route('admin.children.export', $child)">تصدير كل البيانات (JSON)</x-btn>
                    <x-btn class="m-1" variant="danger" wire:click="$set('showDelete', true)">مسح نهائي</x-btn>
                </div>
            </x-card>
            @endcan
        </div>
    </div>

    <x-modal show="showDelete" title="مسح بيانات الطفل نهائيًا">
        <form wire:submit="purge" class="space-y-3">
            <p class="text-sm leading-6">ده هيمسح كل بيانات <strong>{{ $child->name }}</strong> (التسميع، الخريطة، التقييمات، التسجيلات…) ومش هينفع ترجعها. سجل التعديلات هيفضل بدون بيانات شخصية.</p>
            <x-input label="اكتب كود الطفل للتأكيد" model="confirmCode" ltr placeholder="{{ $child->code }}" />
            <x-btn type="submit" variant="danger" class="w-full">امسح نهائيًا</x-btn>
        </form>
    </x-modal>
    <x-invite-result :r="$inviteResult" />
</div>
