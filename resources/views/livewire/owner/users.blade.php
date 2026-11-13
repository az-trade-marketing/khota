@php($roleAr = ['owner' => 'مالك النظام', 'admin' => 'مسؤول المجموعة', 'supervisor' => 'مشرف', 'teacher' => 'محفظ', 'parent' => 'ولي أمر'])
<div class="space-y-4">
    <p class="text-sm text-muted">كل الحسابات في كل المجموعات والحسابات الفردية — مش مرتبطة بالمجموعة المفتوحة دلوقتي. الإجمالي: {{ ar($total) }}</p>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2">
        <x-search placeholder="ابحث بالاسم أو الموبايل أو الإيميل" class="lg:col-span-1 sm:col-span-2" />
        <select wire:model.live="group" class="min-h-[44px] rounded-btn border border-pill-line bg-surface px-2 text-sm" aria-label="المجموعة">
            <option value="0">كل المجموعات</option>
            @foreach ($groups as $g)<option value="{{ $g->id }}">{{ $g->name }}{{ $g->type === 'individual' ? ' (فردي)' : '' }}</option>@endforeach
        </select>
        <select wire:model.live="role" class="min-h-[44px] rounded-btn border border-pill-line bg-surface px-2 text-sm" aria-label="الدور">
            <option value="">كل الأدوار</option>
            @foreach (['admin', 'supervisor', 'teacher', 'parent', 'owner'] as $r)<option value="{{ $r }}">{{ $roleAr[$r] }}</option>@endforeach
        </select>
        <select wire:model.live="only" class="min-h-[44px] rounded-btn border border-pill-line bg-surface px-2 text-sm" aria-label="تصفية">
            <option value="">الكل</option>
            <option value="individual">حسابات فردية («ابدأ لوحدك»)</option>
            <option value="self">عندهم «ملفي أنا»</option>
            <option value="never">عمرهم ما دخلوا</option>
            <option value="forced">لسه لازم يغيّروا كلمة السر</option>
            <option value="suspended">موقوفين</option>
        </select>
    </div>
    <x-table>
        <thead class="bg-paper text-muted"><tr>
            <th class="text-right p-3"><button type="button" wire:click="sortBy('name')" class="font-bold">الاسم</button></th>
            <th class="text-right p-3">الدخول</th><th class="text-right p-3">المجموعات والدور</th><th class="text-right p-3">الأطفال</th>
            <th class="text-right p-3"><button type="button" wire:click="sortBy('last_login_at')" class="font-bold">آخر دخول</button></th><th class="text-right p-3">الحالة</th>
        </tr></thead>
        <tbody>
        @forelse ($rows as $u)
            <tr class="border-t border-line" wire:key="ou-{{ $u->id }}">
                <td class="p-3 font-bold"><a href="{{ route('admin.owner.user', $u->id) }}" wire:navigate class="text-accent underline-offset-2 hover:underline">{{ $u->name }}</a></td>
                <td class="p-3 whitespace-nowrap" dir="ltr" style="text-align: right">{{ $u->mobile ? \App\Support\Ar::digits($u->mobile) : ($u->email ?? '—') }}</td>
                <td class="p-3">
                    @foreach ($memberships[$u->id] ?? [] as $m)
                        <span class="inline-block mb-1 ml-1 px-2 py-0.5 rounded-full text-[12px] {{ $m->team_id ? 'bg-paper border border-line' : 'bg-gold-soft text-gold-ink font-bold' }}">{{ $m->team_id ? ($m->gname ?? '#'.$m->team_id).' · ' : '' }}{{ $roleAr[$m->role] ?? $m->role }}</span>
                    @endforeach
                </td>
                <td class="p-3">{{ ar($kids[$u->id] ?? 0) }}</td>
                <td class="p-3 text-muted whitespace-nowrap">{{ $u->last_login_at ? \App\Support\Ar::date($u->last_login_at) : 'عمره ما دخل' }}</td>
                <td class="p-3">
                    @if (! $u->is_active)<span class="text-red font-bold">موقوف</span>
                    @elseif ($u->must_change_password)<span class="text-gold-ink">لازم يغيّر كلمة السر</span>
                    @else<span class="text-green">شغال</span>@endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="p-6 text-center text-muted">مفيش حسابات بالتصفية دي.</td></tr>
        @endforelse
        </tbody>
    </x-table>
    {{ $rows->links() }}
</div>
