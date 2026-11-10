<div class="space-y-4">
    <x-card title="أرقام واتساب (Cloud API)" sub="من غير رقم + قالب متوافق عليه من Meta، التقارير بتتبعت بلينك wa.me من شاشة التقرير">
        @forelse ($rows as $n)
            <div class="flex items-center border-t border-line py-2 first:border-0 text-sm">
                <div class="flex-1"><b>{{ $n->label }}</b> <span dir="ltr">{{ \App\Support\Ar::digits($n->display_number) }}</span>
                    <div class="text-xs text-muted">{{ collect($n->services)->map(fn ($s) => \App\Livewire\Admin\WhatsappNumbers::SERVICES[$s] ?? $s)->implode('، ') ?: 'مش مربوط بخدمة' }} · {{ $n->active ? 'شغال' : 'موقوف' }}</div></div>
                <x-btn variant="ghost" wire:click="edit({{ $n->id }})">تعديل</x-btn>
                <x-btn variant="ghost" wire:click="test({{ $n->id }})">رسالة تجربة</x-btn>
            </div>
        @empty
            <div class="text-sm text-muted">لسه مفيش أرقام.</div>
        @endforelse
        <div class="flex items-end mt-3"><x-input class="flex-1" label="رقم التجربة" model="testTo" ltr inputmode="tel" /><x-btn class="mr-2" wire:click="create">+ رقم</x-btn></div>
    </x-card>
    <x-card title="سجل الرسائل">
        <x-table>
            <thead class="bg-paper text-muted"><tr><th class="text-right p-2">الوقت</th><th class="text-right p-2">القناة</th><th class="text-right p-2">الخدمة</th><th class="text-right p-2">إلى</th><th class="text-right p-2">الحالة</th></tr></thead>
            <tbody>@foreach ($log as $l)<tr class="border-t border-line"><td class="p-2">{{ \App\Support\Ar::date(\Illuminate\Support\Carbon::parse($l->created_at)) }}</td><td class="p-2" dir="ltr" style="text-align: right">{{ $l->channel }}</td><td class="p-2">{{ $l->service }}</td><td class="p-2" dir="ltr" style="text-align: right">{{ $l->to }}</td><td class="p-2 {{ $l->status === 'failed' ? 'text-red' : '' }}">{{ $l->status }}</td></tr>@endforeach</tbody>
        </x-table>
    </x-card>
    <x-modal show="showForm" title="رقم واتساب">
        <form wire:submit="save" class="space-y-3">
            <x-input label="الاسم" model="f.label" />
            <x-input label="الرقم" model="f.display_number" ltr />
            <x-input label="Phone number ID (من Meta)" model="f.phone_number_id" ltr />
            <x-input label="Access token {{ $editing ? '(سيبه فاضي لو مش هتغيره)' : '' }}" model="f.token" ltr type="password" />
            <div class="text-sm font-bold">الخدمات والقوالب</div>
            @foreach (\App\Livewire\Admin\WhatsappNumbers::SERVICES as $k => $l)
                <div class="flex items-center"><label class="w-40 flex items-center text-sm"><input type="checkbox" value="{{ $k }}" wire:model="f.services" class="w-5 h-5 ml-2">{{ $l }}</label>
                    <input wire:model="f.templates.{{ $k }}" placeholder="اسم القالب" dir="ltr" class="flex-1 min-h-[40px] rounded-btn border border-pill-line px-2 text-sm"></div>
            @endforeach
            <label class="flex items-center min-h-[44px]"><input type="checkbox" wire:model="f.active" class="w-5 h-5 ml-2"> شغال</label>
            <x-btn type="submit" class="w-full">حفظ</x-btn>
        </form>
    </x-modal>
</div>
