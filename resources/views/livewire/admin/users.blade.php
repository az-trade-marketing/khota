<div class="space-y-4">
    <x-search placeholder="ابحث بالاسم أو الموبايل أو الإيميل" />
    <x-table>
        <thead class="bg-paper text-muted"><tr><th class="text-right p-3">الاسم</th><th class="text-right p-3">الدخول</th><th class="text-right p-3">الأدوار</th><th class="text-right p-3">آخر دخول</th><th class="p-3"></th></tr></thead>
        <tbody>
        @foreach ($rows as $u)
            <tr class="border-t border-line" wire:key="us-{{ $u->id }}">
                <td class="p-3 font-bold">{{ $u->name }}</td>
                <td class="p-3" dir="ltr" style="text-align: right">{{ $u->email ?? \App\Support\Ar::digits($u->mobile) }}</td>
                <td class="p-3">{{ $u->roleLabel() ?: '—' }}</td>
                <td class="p-3 text-muted">{{ $u->last_login_at ? \App\Support\Ar::date($u->last_login_at) : '—' }}</td>
                <td class="p-3 text-left whitespace-nowrap">
                    @if ($u->mobile)<x-btn variant="ghost" wire:click="reset_({{ $u->id }})">لينك كلمة سر</x-btn>@endif
                    <x-btn variant="ghost" wire:click="edit({{ $u->id }})">الأدوار</x-btn>
                    @if ($u->id !== auth()->id() && ! $u->isOwner())
                        <span x-data="{ c: false }" class="inline-block">
                            <x-btn variant="ghost" x-show="!c" x-on:click="c = true" class="text-red">شيل من المجموعة</x-btn>
                            <x-btn variant="danger" x-show="c" x-cloak wire:click="removeFromGroup({{ $u->id }})">متأكد؟ شيله</x-btn>
                        </span>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </x-table>
    {{ $rows->links() }}
    <x-modal show="showForm" title="الأدوار">
        <form wire:submit="save" class="space-y-2">
            @foreach (['admin' => 'إدارة الدار', 'supervisor' => 'مشرف', 'teacher' => 'محفظ', 'parent' => 'ولي أمر'] as $k => $l)
                <label class="flex items-center min-h-[44px] {{ $k === 'admin' && ! auth()->user()->hasRole('owner') ? 'opacity-50' : '' }}">
                    <input type="checkbox" value="{{ $k }}" wire:model="roles" class="w-5 h-5 ml-2" @disabled($k === 'admin' && ! auth()->user()->hasRole('owner'))> {{ $l }}</label>
            @endforeach
            <p class="text-xs text-muted">مستخدم واحد ممكن يبقى محفظ وولي أمر في نفس الوقت. دور «إدارة الدار» يحدده المالك بس.</p>
            <x-btn type="submit" class="w-full">حفظ</x-btn>
        </form>
    </x-modal>
    <x-invite-result :r="$inviteResult" />
</div>
