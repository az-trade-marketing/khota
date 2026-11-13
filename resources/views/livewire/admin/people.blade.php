<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between">
        <x-search placeholder="ابحث بالاسم أو الموبايل" />
        <div class="flex mt-2 lg:mt-0"><x-btn variant="ghost" :href="route('admin.export', ['list' => $kind === 'teacher' ? 'teachers' : 'parents'])">تصدير Excel</x-btn><x-btn wire:click="create" class="mr-2">{{ $newLabel }}</x-btn></div>
    </div>
    <x-table>
        <thead class="bg-paper text-muted"><tr>
            <th class="text-right p-3"><button wire:click="sortBy('name')">الاسم</button></th><th class="text-right p-3">الموبايل</th>
            <th class="text-right p-3">{{ $kind === 'teacher' ? 'المجموعات الفرعية' : 'الأطفال' }}</th>
            <th class="text-right p-3"><button wire:click="sortBy('last_login_at')">آخر دخول</button></th><th class="p-3"></th>
        </tr></thead>
        <tbody>
        @forelse ($rows as $u)
            <tr class="border-t border-line {{ $u->is_active ? '' : 'opacity-60' }}" wire:key="u-{{ $u->id }}">
                <td class="p-3 font-bold">{{ $u->name }}</td>
                <td class="p-3" dir="ltr" style="text-align: right">{{ \App\Support\Ar::digits($u->mobile) }}</td>
                <td class="p-3">{{ $kind === 'teacher' ? ($u->halaqat->pluck('name')->implode('، ') ?: '—') : ($u->guardianOf->pluck('name')->implode('، ') ?: '—') }}</td>
                <td class="p-3 text-muted">{{ $u->last_login_at ? \App\Support\Ar::date($u->last_login_at) : ($u->password_changed_at ? '—' : 'لسه مدخلش') }}</td>
                <td class="p-3 text-left whitespace-nowrap">
                    <x-btn variant="ghost" wire:click="reinvite({{ $u->id }})">لينك دخول</x-btn>
                    <x-btn variant="ghost" wire:click="edit({{ $u->id }})">تعديل</x-btn>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="p-6 text-center text-muted">مفيش حد لسه.</td></tr>
        @endforelse
        </tbody>
    </x-table>
    {{ $rows->links() }}

    <x-modal show="showForm" :title="$editing ? 'تعديل' : $newLabel">
        <form wire:submit="save" class="space-y-4">
            <x-input label="الاسم" model="f.name" />
            <x-input label="رقم الموبايل (مصري)" model="f.mobile" ltr inputmode="tel" hint="بيتحول تلقائي لصيغة 01xxxxxxxxx. ده اللي هيدخل بيه." />
            <x-input label="الإيميل (اختياري)" model="f.email" ltr type="email" />
            @if ($editing)<label class="flex items-center min-h-[44px]"><input type="checkbox" wire:model="f.is_active" class="w-5 h-5 ml-2"> الحساب شغال</label>@endif
            <x-btn type="submit" class="w-full">{{ $editing ? 'حفظ' : 'حفظ وعمل لينك الدخول' }}</x-btn>
        </form>
    </x-modal>
    <x-invite-result :r="$inviteResult" />
</div>
