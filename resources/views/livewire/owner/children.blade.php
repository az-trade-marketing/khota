<div class="space-y-4">
    <div class="grid sm:grid-cols-2 gap-2">
        <x-search placeholder="ابحث باسم الطفل أو الكود" />
        <select wire:model.live="group" class="min-h-[44px] rounded-btn border border-pill-line bg-surface px-2 text-sm" aria-label="المجموعة">
            <option value="0">كل المجموعات</option>@foreach ($groups as $g)<option value="{{ $g->id }}">{{ $g->name }}</option>@endforeach
        </select>
    </div>
    <x-table>
        <thead class="bg-paper text-muted"><tr><th class="text-right p-3">الطفل</th><th class="text-right p-3">المجموعة · المجموعة الفرعية</th><th class="text-right p-3">المحفظ</th><th class="text-right p-3">ولي الأمر</th><th class="p-3"></th></tr></thead>
        <tbody>
        @forelse ($rows as $c)
            @php($ps = $places[$c->id] ?? collect())
            <tr class="border-t border-line align-top" wire:key="oc-{{ $c->id }}">
                <td class="p-3"><span class="font-bold">{{ $c->name }}</span><div class="text-xs text-muted">{{ $c->code }}{{ $c->self_user_id ? ' · «ملفي أنا»' : '' }}</div></td>
                <td class="p-3">@forelse ($ps as $p)<div>{{ $p->gname }}{{ $p->hname ? ' · '.$p->hname : '' }}</div>@empty<span class="text-muted">—</span>@endforelse</td>
                <td class="p-3">{{ $ps->pluck('teacher_id')->filter()->map(fn ($t) => $teachers[$t] ?? '')->filter()->implode('، ') ?: '—' }}</td>
                <td class="p-3">@foreach ($guardians[$c->id] ?? [] as $gu)<a class="block text-accent" href="{{ route('admin.owner.user', $gu->id) }}" wire:navigate>{{ $gu->name }}{{ $gu->family_teacher ? ' (هو المحفظ)' : '' }}</a>@endforeach</td>
                <td class="p-3 text-left"><x-btn variant="ghost" wire:click="toggle({{ $c->id }})">انقل / اربط</x-btn></td>
            </tr>
            @if ($open === $c->id)
                <tr class="bg-paper" wire:key="oc-open-{{ $c->id }}"><td colspan="5" class="p-3">
                    <div class="flex flex-wrap items-end text-sm [&>*]:m-1.5">
                        <label>المجموعة<select wire:model.live="toGroup" class="block mt-1 min-h-[44px] rounded-btn border border-pill-line bg-surface px-2"><option value="0">نفس المجموعة</option>@foreach ($groups as $g)<option value="{{ $g->id }}">{{ $g->name }}</option>@endforeach</select></label>
                        <label>المجموعة الفرعية<select wire:model="toSub" class="block mt-1 min-h-[44px] rounded-btn border border-pill-line bg-surface px-2"><option value="0">من غير</option>@foreach ($subs as $h)<option value="{{ $h->id }}">{{ $h->name }}</option>@endforeach</select></label>
                        @foreach ($ps as $p)
                            <x-btn wire:click="move({{ $c->id }}, {{ $p->group_id }})">انقل من «{{ $p->gname }}»</x-btn>
                            @if ($ps->count() > 1)<x-btn variant="ghost" class="text-red" wire:click="unlink({{ $c->id }}, {{ $p->group_id }})">شيله من «{{ $p->gname }}»</x-btn>@endif
                        @endforeach
                        <x-btn variant="outline" wire:click="link({{ $c->id }})">ضيفه للمجموعة دي كمان</x-btn>
                    </div>
                    <p class="text-xs text-muted mt-2">النقل والربط مش بيمسح أي حاجة من حفظه.</p>
                </td></tr>
            @endif
        @empty
            <tr><td colspan="5" class="p-6 text-center text-muted">مفيش.</td></tr>
        @endforelse
        </tbody>
    </x-table>
    {{ $rows->links() }}
</div>
