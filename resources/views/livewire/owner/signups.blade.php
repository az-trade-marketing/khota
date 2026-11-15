<div class="space-y-4">
    <div class="flex items-center [&>*]:m-1 flex-wrap">
        <x-pill :on="$show === 'new'" wire:click="$set('show', 'new')">جديدة ({{ ar($newCount) }})</x-pill>
        <x-pill :on="$show === 'all'" wire:click="$set('show', 'all')">الكل</x-pill>
        <span class="text-sm text-muted">التسجيل مفتوح من غير موافقة — راجع الملفات الجديدة، اتواصل لو فيه مشكلة، واقفل لو فيه خطورة.</span>
    </div>
    @forelse ($rows as $s)
        <div class="bg-surface rounded-card border {{ $s->status === 'new' ? 'border-gold' : 'border-line' }} p-4 space-y-2" wire:key="su-{{ $s->id }}">
            <div class="flex flex-wrap items-start">
                <div class="flex-1 min-w-[200px]">
                    <a href="{{ route('admin.owner.user', $s->user_id) }}" wire:navigate class="font-bold text-lg text-accent">{{ $s->uname ?? '—' }}</a>
                    <span class="mr-2 px-2 py-0.5 rounded-full text-[12px] bg-paper border border-line">{{ $types[$s->type][0] ?? $s->type }}</span>
                    @if ($s->status === 'closed')<span class="mr-1 text-red text-sm font-bold">مقفول</span>@elseif ($s->status === 'reviewed')<span class="mr-1 text-green text-sm">اتراجع ✓</span>@endif
                    <div class="text-sm text-muted">@if ($s->group_id)<a class="text-accent" href="{{ route('admin.owner.group', $s->group_id) }}" wire:navigate>{{ $s->gname }}</a> · @endif
                        {{ \App\Support\Ar::date(\Illuminate\Support\Carbon::parse($s->created_at)) }} · اتأكد {{ $s->verified_via === 'whatsapp' ? 'بواتساب' : 'بالإيميل' }}</div>
                    <div class="text-sm" dir="ltr" style="text-align: right">{{ $s->mobile ? \App\Support\Ar::digits($s->mobile) : '' }}{{ $s->email ? ' · '.$s->email : '' }}</div>
                    <div class="text-sm text-muted">نشاط: آخر دخول {{ $s->last_login_at ? \App\Support\Ar::date(\Illuminate\Support\Carbon::parse($s->last_login_at)) : '—' }} · {{ ar($kids[$s->group_id] ?? 0) }} طفل · {{ ar($recs[$s->group_id] ?? 0) }} تسميع</div>
                    @if ($s->note)<div class="text-sm bg-paper rounded-btn p-2 mt-1 whitespace-pre-line">{{ $s->note }}</div>@endif
                </div>
            </div>
            <div class="flex flex-wrap [&>*]:m-1">
                @if ($s->mobile)<a href="https://wa.me/2{{ ltrim($s->mobile, '+') }}?text={{ rawurlencode('السلام عليكم '.$s->uname.' — معاك فريق «خُطى»') }}" target="_blank" rel="noopener" class="min-h-[44px] px-4 rounded-btn bg-green text-white font-bold flex items-center">تواصل واتساب</a>@endif
                @if ($s->status === 'new')<x-btn variant="outline" wire:click="reviewed({{ $s->id }})">اتراجع ✓</x-btn>@endif
                <x-btn variant="ghost" wire:click="$set('noteFor', {{ $s->id }})">ملاحظة</x-btn>
                @if ($s->status !== 'closed')<x-btn variant="ghost" class="text-red" wire:click="$set('closing', {{ $s->id }})">اقفل الحساب</x-btn>@endif
            </div>
            @if ($noteFor === $s->id)
                <form wire:submit="saveNote" class="flex [&>*]:m-1"><input wire:model="note" class="flex-1 min-h-[44px] rounded-btn border border-pill-line px-2" placeholder="ملاحظتك (مش بتظهر للشخص)"><x-btn type="submit">احفظ</x-btn></form>
            @endif
            @if ($closing === $s->id)
                <form wire:submit="close({{ $s->id }})" class="space-y-2 bg-red-soft rounded-btn p-3">
                    <label class="block text-sm font-bold">سبب القفل (بيوصل للشخص)<input wire:model="reason" class="mt-1 w-full min-h-[44px] rounded-btn border border-pill-line px-2"></label>
                    <x-field-error name="reason" />
                    <div class="flex [&>*]:m-1"><x-btn type="submit" variant="danger">اقفل الحساب والمجموعة اللي عملها</x-btn><x-btn variant="ghost" wire:click="$set('closing', null)">إلغاء</x-btn></div>
                </form>
            @endif
        </div>
    @empty
        <p class="text-muted">مفيش تسجيلات {{ $show === 'new' ? 'جديدة' : '' }}.</p>
    @endforelse
    {{ $rows->links() }}
    @if ($legacy->isNotEmpty())
        <x-card title="طلبات مجموعات قديمة (قبل التسجيل المفتوح)" sub="وافق عليها من «كل المجموعات»">
            @foreach ($legacy as $l)<div class="text-sm border-t border-line py-2 first:border-0"><b>{{ $l->name }}</b> · {{ $l->manager_name }} · <span dir="ltr">{{ \App\Support\Ar::digits($l->manager_mobile) }}</span></div>@endforeach
            <a href="{{ route('admin.groups') }}" wire:navigate class="text-accent font-bold text-sm">افتح «كل المجموعات» ‹</a>
        </x-card>
    @endif
</div>
