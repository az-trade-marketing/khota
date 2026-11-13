<div class="space-y-4">
    <div class="flex flex-wrap items-end -m-1">
        <div class="m-1"><label class="block text-sm font-bold mb-1" for="fp">الشهر</label><input id="fp" type="month" wire:model.live="period" class="min-h-[44px] rounded-btn border border-pill-line bg-surface px-3"></div>
        <div class="m-1 flex"><x-pill :on="$show === 'all'" wire:click="$set('show', 'all')" class="ml-1">الكل</x-pill><x-pill :on="$show === 'unpaid'" wire:click="$set('show', 'unpaid')">اللي لسه مدفعش</x-pill></div>
        <div class="m-1 flex items-end"><x-input type="number" label="الاشتراك الشهري (جنيه)" model="defaultAmount" class="w-44" /><x-btn class="mr-2" wire:click="generate">اعمل رسوم الشهر</x-btn></div>
    </div>
    <x-field-error name="defaultAmount" />
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-surface rounded-tile border border-line p-3"><div class="text-xl font-bold">{{ \App\Support\Ar::num($tot->a ?? 0) }}</div><div class="text-xs text-muted">المطلوب</div></div>
        <div class="bg-surface rounded-tile border border-line p-3"><div class="text-xl font-bold text-green">{{ \App\Support\Ar::num($tot->p ?? 0) }}</div><div class="text-xs text-muted">المدفوع</div></div>
        <div class="bg-surface rounded-tile border border-line p-3"><div class="text-xl font-bold text-red">{{ \App\Support\Ar::num(($tot->a ?? 0) - ($tot->p ?? 0)) }}</div><div class="text-xs text-muted">الباقي</div></div>
        <div class="bg-surface rounded-tile border border-line p-3"><div class="text-xl font-bold">{{ ar((int) ($tot->u ?? 0)) }} / {{ ar((int) ($tot->n ?? 0)) }}</div><div class="text-xs text-muted">لسه مدفعوش</div></div>
    </div>
    <x-table>
        <thead class="bg-paper text-muted"><tr><th class="text-right p-3">الطفل</th><th class="text-right p-3">المجموعة الفرعية</th><th class="text-right p-3">المطلوب</th><th class="text-right p-3">المدفوع</th><th class="text-right p-3">الطريقة</th><th class="text-right p-3">الإيصال</th><th class="p-3"></th></tr></thead>
        <tbody>
        @forelse ($rows as $f)
            <tr class="border-t border-line">
                <td class="p-3 font-bold">{{ $f->child }}</td><td class="p-3">{{ $f->halaqa ?? 'مع الأسرة' }}</td>
                <td class="p-3">{{ \App\Support\Ar::num($f->amount) }}</td><td class="p-3 {{ $f->paid_amount >= $f->amount ? 'text-green font-bold' : '' }}">{{ \App\Support\Ar::num($f->paid_amount) }}</td>
                <td class="p-3">{{ \App\Livewire\Admin\Fees::METHODS[$f->method] ?? '—' }}</td><td class="p-3" dir="ltr" style="text-align: right">{{ $f->receipt_no }}</td>
                <td class="p-3 text-left">@if ($f->paid_amount < $f->amount)<x-btn variant="ghost" wire:click="pay({{ $f->id }})">تسجيل دفع</x-btn>@endif</td>
            </tr>
        @empty
            <tr><td colspan="7" class="p-6 text-center text-muted">مفيش رسوم للشهر ده — اكتب الاشتراك واضغط «اعمل رسوم الشهر».</td></tr>
        @endforelse
        </tbody>
    </x-table>
    <x-modal show="showPay" title="تسجيل دفع">
        <form wire:submit="savePay" class="space-y-3">
            <x-input type="number" step="0.01" label="المبلغ" model="p.amount" />
            <div class="flex flex-wrap -m-[3px]">@foreach (\App\Livewire\Admin\Fees::METHODS as $k => $l)<x-pill class="m-[3px]" :on="($p['method'] ?? '') === $k" wire:click="$set('p.method', '{{ $k }}')">{{ $l }}</x-pill>@endforeach</div>
            <x-input label="ملاحظة" model="p.note" />
            <x-btn type="submit" class="w-full">حفظ</x-btn>
        </form>
    </x-modal>
</div>
