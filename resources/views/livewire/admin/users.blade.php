<div class="space-y-4">
    @php($jg = \App\Support\GroupContext::group())
    @if ($jg && $jg->type !== 'individual' && auth()->user()->can('users.manage'))
        <div class="bg-surface rounded-card border border-line p-3 text-sm space-y-2">
            <div class="font-bold">لينك انضمام للي بيحفظوا لوحدهم («ابدأ لوحدك»)</div>
            <p class="text-muted leading-6">اللي عامل حساب فردي يفتح اللينك ده ويدوس «انضم» — بينضم للمجموعة وحفظه كله معاه. لو اللينك اتنشر غلط، اعمل واحد جديد والقديم يبطل.</p>
            @if ($jg->join_token)
                <div class="flex"><input readonly value="{{ route('join.show', $jg->join_token) }}" dir="ltr" class="flex-1 min-h-[44px] rounded-btn border border-line px-2 text-xs" aria-label="لينك الانضمام">
                    <a href="https://wa.me/?text={{ rawurlencode('انضم لـ«'.$jg->name.'» في «خُطا»: '.route('join.show', $jg->join_token)) }}" target="_blank" rel="noopener" class="mr-2 min-h-[44px] px-3 rounded-btn bg-green text-white font-bold flex items-center">واتساب</a></div>
            @endif
            <x-btn variant="outline" wire:click="rotateJoin">{{ $jg->join_token ? 'لينك جديد (القديم يبطل)' : 'اعمل لينك انضمام' }}</x-btn>
        </div>
    @endif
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
                    <x-btn variant="ghost" wire:click="tempPassword({{ $u->id }})">اعمل كلمة سر مؤقتة</x-btn>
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
    <x-temp-password :r="$tempResult" />
</div>
