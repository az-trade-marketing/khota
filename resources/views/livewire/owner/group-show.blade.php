@php($roleAr = ['admin' => 'مسؤول المجموعة', 'supervisor' => 'مشرف', 'teacher' => 'محفظ', 'parent' => 'ولي أمر'])
<div class="space-y-4">
    <a href="{{ route('admin.groups') }}" wire:navigate class="text-sm text-accent">‹ كل المجموعات</a>
    <div class="bg-surface rounded-card border border-line p-4 flex flex-wrap items-center [&>*]:m-1.5">
        <div class="flex-1 min-w-[200px]">
            <div class="text-xl font-bold">{{ $g->name }} @if ($g->protected)<span class="text-xs font-normal px-2 py-0.5 rounded-full bg-gold-soft text-gold-ink align-middle">محمية</span>@endif</div>
            <div class="text-sm text-muted">{{ ['dar' => 'دار', 'mosque' => 'مسجد', 'family' => 'عائلة', 'individual' => 'حساب فردي'][$g->type] ?? $g->type }} · {{ ar($members->count()) }} عضو · {{ ar($subs->count()) }} مجموعة فرعية · {{ ar($kidCount) }} طفل · {{ $g->status === 'active' ? 'شغالة' : 'موقوفة' }}</div>
        </div>
        @if ($g->type !== 'individual')
            <form method="POST" action="{{ route('group.switch') }}">@csrf<input type="hidden" name="group_id" value="{{ $g->id }}"><input type="hidden" name="to" value="admin">
                <x-btn type="submit">ادخل المجموعة كمالك</x-btn></form>
            <a href="{{ route('admin.features', ['group' => $g->id]) }}" wire:navigate class="min-h-[44px] px-4 rounded-btn border border-accent text-accent font-bold flex items-center">الخصائص</a>
            <a href="{{ route('admin.owner.users', ['group' => $g->id]) }}" wire:navigate class="min-h-[44px] px-4 rounded-btn border border-pill-line font-bold flex items-center">أعضاؤها في «كل المستخدمين»</a>
            <a href="{{ route('admin.owner.children', ['group' => $g->id]) }}" wire:navigate class="min-h-[44px] px-4 rounded-btn border border-pill-line font-bold flex items-center">أطفالها</a>
        @endif
    </div>
    <div class="grid lg:grid-cols-2 gap-4">
        <section class="bg-surface rounded-card border border-line p-4" aria-labelledby="gm">
            <h2 id="gm" class="font-bold mb-2">الأعضاء</h2>
            @forelse ($members as $id => $rs)
                <a href="{{ route('admin.owner.user', $id) }}" wire:navigate class="flex items-center min-h-[44px] border-t border-line first:border-0 text-sm">
                    <span class="flex-1 font-bold">{{ $rs->first()->name }}</span>
                    <span class="text-muted ml-2">{{ $rs->pluck('role')->map(fn ($r) => $roleAr[$r] ?? $r)->implode(' · ') }}</span>
                    <span class="text-xs {{ $rs->first()->last_login_at ? 'text-muted' : 'text-gold-ink' }}">{{ $rs->first()->last_login_at ? \App\Support\Ar::date(\Illuminate\Support\Carbon::parse($rs->first()->last_login_at)) : 'عمره ما دخل' }}</span>
                </a>
            @empty
                <p class="text-sm text-muted">مفيش أعضاء.</p>
            @endforelse
            @foreach ($guardians as $gu)
                <a href="{{ route('admin.owner.user', $gu->id) }}" wire:navigate class="flex items-center min-h-[44px] border-t border-line text-sm"><span class="flex-1">{{ $gu->name }}</span><span class="text-muted">ولي أمر طفل هنا</span></a>
            @endforeach
        </section>
        <section class="bg-surface rounded-card border border-line p-4" aria-labelledby="gs">
            <h2 id="gs" class="font-bold mb-2">المجموعات الفرعية والمسؤولين</h2>
            @forelse ($subs as $h)
                <div class="border-t border-line first:border-0 py-2 text-sm">
                    <div class="font-bold">{{ $h->name }} <span class="text-muted font-normal">· {{ ar($subCounts[$h->id] ?? 0) }} طفل</span></div>
                    <div class="text-muted">المسؤول: @if ($h->teacher_id)<a class="text-accent" href="{{ route('admin.owner.user', $h->teacher_id) }}" wire:navigate>{{ $h->teacher }}</a>@else — @endif
                        @foreach ($resp[$h->id] ?? [] as $r) · {{ $r->name }}@endforeach</div>
                </div>
            @empty
                <p class="text-sm text-muted">مفيش مجموعات فرعية.</p>
            @endforelse
        </section>
    </div>
    <section class="bg-surface rounded-card border border-line p-4" aria-labelledby="gk">
        <h2 id="gk" class="font-bold mb-2">الأطفال ({{ ar($kidCount) }})</h2>
        <div class="flex flex-wrap text-sm [&>*]:m-1.5">
            @forelse ($kids as $c)<span class="px-3 py-1 rounded-full bg-paper border border-line">{{ $c->name }} <span class="text-muted">{{ $c->code }}</span>{{ $c->self_user_id ? ' · «أنا»' : '' }}</span>@empty<span class="text-muted">مفيش.</span>@endforelse
        </div>
    </section>
</div>
