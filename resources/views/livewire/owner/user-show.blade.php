@php($roleAr = ['owner' => 'مالك النظام'] + \App\Livewire\Owner\UserShow::ROLES)
<div class="space-y-4">
    <a href="{{ route('admin.owner.users') }}" wire:navigate class="text-sm text-accent">‹ كل المستخدمين</a>
    <div class="bg-surface rounded-card border border-line p-4 flex flex-wrap items-center [&>*]:m-1.5">
        <div class="flex-1 min-w-[200px]">
            <div class="text-xl font-bold">{{ $u->name }}</div>
            <div class="text-sm text-muted" dir="ltr" style="text-align: right">{{ $u->mobile ? \App\Support\Ar::digits($u->mobile) : ($u->email ?? '—') }}</div>
            <div class="text-sm mt-1">
                @if (! $u->is_active)<span class="text-red font-bold">موقوف</span>@else<span class="text-green">شغال</span>@endif
                · آخر دخول: {{ $u->last_login_at ? \App\Support\Ar::date($u->last_login_at) : 'عمره ما دخل' }}
                @if ($u->must_change_password) · <span class="text-gold-ink">لازم يغيّر كلمة السر</span>@endif
            </div>
        </div>
        @unless ($u->isOwner())
            <x-btn variant="outline" wire:click="tempPassword">اعمل كلمة سر مؤقتة</x-btn>
            <span x-data="{ c: false }"><x-btn variant="outline" x-show="!c" x-on:click="c = true">اعمل خروج من كل الأجهزة</x-btn>
                <x-btn variant="danger" x-show="c" x-cloak wire:click="forceLogout" x-on:click="c = false">متأكد؟ اخرج</x-btn></span>
            <x-btn :variant="$u->is_active ? 'danger' : 'primary'" wire:click="toggleActive">{{ $u->is_active ? 'أوقف الحساب' : 'شغّل الحساب' }}</x-btn>
        @else
            <span class="text-sm text-muted">حساب مالك النظام — بيتغيّر من «كلمة السر» بس.</span>
        @endunless
    </div>

    <div class="grid lg:grid-cols-2 gap-4">
        <section class="bg-surface rounded-card border border-line p-4 space-y-3" aria-labelledby="h-groups">
            <h2 id="h-groups" class="font-bold">المجموعات والدور في كل واحدة</h2>
            @forelse ($memberships as $gid => $ms)
                @php($first = $ms->first())
                <div class="rounded-btn bg-paper p-3">
                    <div class="font-bold text-sm">{{ $gid ? ($first->gname ?? '#'.$gid) : 'مستوى المنصة' }}{{ $first->gtype === 'individual' ? ' (ملفه الشخصي)' : '' }}{{ $first->protected ? ' · محمية' : '' }}</div>
                    @if ($gid && $first->gtype !== 'individual')
                        <div class="flex flex-wrap mt-2 [&>*]:m-1">
                            @foreach (\App\Livewire\Owner\UserShow::ROLES as $r => $l)
                                @php($has = $ms->contains('role', $r))
                                <button type="button" wire:click="setRole({{ $gid }}, '{{ $r }}', {{ $has ? 'false' : 'true' }})" aria-pressed="{{ $has ? 'true' : 'false' }}"
                                        class="min-h-[40px] px-3 rounded-full text-sm border {{ $has ? 'bg-deep text-on-deep border-deep font-bold' : 'bg-surface border-pill-line' }}">{{ $has ? '✓ ' : '' }}{{ $l }}</button>
                            @endforeach
                        </div>
                        <a href="{{ route('admin.owner.group', $gid) }}" wire:navigate class="inline-block mt-2 text-sm text-accent">افتح المجموعة ‹</a>
                    @else
                        <div class="text-sm text-muted mt-1">{{ $ms->pluck('role')->map(fn ($r) => $roleAr[$r] ?? $r)->implode(' · ') }}</div>
                    @endif
                </div>
            @empty
                <p class="text-sm text-muted">مش عضو في أي مجموعة.</p>
            @endforelse
            <form wire:submit="addMembership" class="flex flex-wrap items-end [&>*]:m-1.5">
                <label class="flex-1 min-w-[160px] text-sm">ضيفه لمجموعة
                    <select wire:model="addGroup" class="mt-1 w-full min-h-[44px] rounded-btn border border-pill-line bg-surface px-2">
                        <option value="0">اختار…</option>@foreach ($realGroups as $g)<option value="{{ $g->id }}">{{ $g->name }}</option>@endforeach
                    </select></label>
                <label class="text-sm">بدور
                    <select wire:model="addRole" class="mt-1 min-h-[44px] rounded-btn border border-pill-line bg-surface px-2">@foreach (\App\Livewire\Owner\UserShow::ROLES as $r => $l)<option value="{{ $r }}">{{ $l }}</option>@endforeach</select></label>
                <x-btn type="submit">ضيف</x-btn>
            </form>
            @if ($responsible->isNotEmpty())
                <div class="text-sm"><b>مسؤول عن:</b> {{ $responsible->map(fn ($h) => $h->name.' ('.$h->gname.')')->implode(' · ') }}</div>
            @endif
        </section>

        <section class="bg-surface rounded-card border border-line p-4 space-y-3" aria-labelledby="h-kids">
            <h2 id="h-kids" class="font-bold">الأطفال المربوطين بيه</h2>
            @forelse ($children as $c)
                <div class="rounded-btn bg-paper p-3 text-sm">
                    <div class="flex items-center">
                        <span class="flex-1 font-bold">{{ $c->name }} <span class="text-muted font-normal">{{ $c->code }}</span>{{ $c->self_user_id === $u->id ? ' · «ملفي أنا»' : '' }}</span>
                        <span x-data="{ c: false }"><button type="button" x-show="!c" x-on:click="c = true" class="min-h-[40px] px-2 text-red">فك الربط</button>
                            <button type="button" x-show="c" x-cloak wire:click="unlinkChild({{ $c->id }})" class="min-h-[40px] px-2 text-red font-bold">متأكد؟</button></span>
                    </div>
                    <div class="text-muted">{{ ($childGroups[$c->id] ?? collect())->map(fn ($g) => $g->gname.($g->hname ? ' · '.$g->hname : ''))->implode(' — ') ?: 'من غير مجموعة' }}</div>
                    <label class="flex items-center mt-2 min-h-[40px]">
                        <button type="button" role="switch" aria-checked="{{ $c->family_teacher ? 'true' : 'false' }}" wire:click="toggleTeacher({{ $c->id }})"
                                class="w-12 h-7 rounded-full ml-2 relative {{ $c->family_teacher ? 'bg-green' : 'bg-track' }}"><span class="absolute top-1 w-5 h-5 rounded-full bg-surface {{ $c->family_teacher ? 'left-1' : 'right-1' }}"></span></button>
                        ولي الأمر هو المحفظ للطفل ده
                    </label>
                </div>
            @empty
                <p class="text-sm text-muted">مفيش أطفال مربوطين.</p>
            @endforelse
            <div class="text-sm">
                <label class="block">اربطه بطفل (اكتب الاسم أو الكود)
                    <input wire:model.live.debounce.300ms="childQ" class="mt-1 w-full min-h-[44px] rounded-btn border border-pill-line px-2" placeholder="مثلًا CH-0012"></label>
                <select wire:model="relation" class="mt-1 min-h-[40px] rounded-btn border border-pill-line bg-surface px-2" aria-label="صلة القرابة">
                    <option value="father">أب</option><option value="mother">أم</option><option value="guardian">ولي أمر</option><option value="other">تاني</option></select>
                @foreach ($found as $f)
                    <button type="button" wire:click="linkChild({{ $f->id }})" class="block w-full text-right min-h-[40px] px-2 mt-1 rounded-btn bg-paper">ربط بـ {{ $f->name }} <span class="text-muted">{{ $f->code }}</span></button>
                @endforeach
            </div>
        </section>

        <section class="bg-surface rounded-card border border-line p-4 space-y-2" aria-labelledby="h-self">
            <h2 id="h-self" class="font-bold">«ملفي أنا» (حفظه هو كشخص كبير)</h2>
            @if ($self)
                <p class="text-sm text-muted">عنده ملف خاص بيه ({{ $self->code }}). يظهر في:</p>
                @foreach ($realGroups->whereIn('id', array_keys($memberships->toArray())) as $g)
                    <label class="flex items-center min-h-[40px] text-sm">
                        <button type="button" role="switch" aria-checked="{{ in_array($g->id, $selfGroups) ? 'true' : 'false' }}" wire:click="share({{ $g->id }})"
                                class="w-12 h-7 rounded-full ml-2 relative {{ in_array($g->id, $selfGroups) ? 'bg-green' : 'bg-track' }}"><span class="absolute top-1 w-5 h-5 rounded-full bg-surface {{ in_array($g->id, $selfGroups) ? 'left-1' : 'right-1' }}"></span></button>
                        اعرض حفظي في «{{ $g->name }}»</label>
                @endforeach
            @else
                <p class="text-sm text-muted">مفيش «ملفي أنا».</p>
                <x-btn variant="outline" wire:click="enableSelf">شغّل «ملفي أنا» (خاص بيه)</x-btn>
            @endif
        </section>

        <section class="bg-surface rounded-card border border-line p-4 space-y-2" aria-labelledby="h-push">
            <h2 id="h-push" class="font-bold">أجهزة التذكير</h2>
            @forelse ($push as $p)
                <div class="text-sm">{{ str_contains($p->endpoint, 'apple') ? 'آيفون' : (str_contains($p->endpoint, 'mozilla') ? 'فايرفوكس' : 'أندرويد / كروم') }} · مشترك من {{ \App\Support\Ar::date(\Illuminate\Support\Carbon::parse($p->created_at)) }}</div>
            @empty
                <p class="text-sm text-muted">مش مفعّل التذكير على أي جهاز.</p>
            @endforelse
        </section>
    </div>

    <section class="bg-surface rounded-card border border-line p-4" aria-labelledby="h-act">
        <h2 id="h-act" class="font-bold mb-2">آخر حاجات حصلت</h2>
        @forelse ($activity as $a)
            <div class="text-sm border-t border-line py-2 first:border-0"><span class="text-muted">{{ \App\Support\Ar::date(\Illuminate\Support\Carbon::parse($a->created_at)) }}</span> · {{ $a->log_name }} · <span dir="ltr">{{ $a->description }}</span>{{ $a->causer_id && $a->causer_id !== $u->id ? ' (بواسطة غيره)' : '' }}</div>
        @empty
            <p class="text-sm text-muted">مفيش.</p>
        @endforelse
    </section>
    <x-temp-password :r="$tempResult" />
</div>
