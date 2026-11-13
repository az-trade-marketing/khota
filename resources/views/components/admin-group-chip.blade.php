{{-- UPDATE-07 W0: the ACTIVE group, always visible at the top of the admin sidebar, with «بدّل المجموعة» (owner: every
     active group; a manager of several groups: his groups). Posting keeps you in the admin area. --}}
@php($u = auth()->user())
@php($cur = \App\Support\GroupContext::group())
@php($ids = \App\Support\GroupContext::groupsFor($u))
@php($list = \App\Models\Group::whereIn('id', $ids)->where('type', '!=', 'individual')->orderByRaw('id = ? desc', [$cur?->id ?? 0])->orderBy('name')->get(['id', 'name', 'type', 'protected']))
<div x-data="{ open: false, q: '' }" class="relative" {{ $attributes }}>
    <button type="button" x-on:click="open = !open" :aria-expanded="open ? 'true' : 'false'" aria-haspopup="listbox"
            class="w-full flex items-center min-h-[52px] px-3 rounded-btn bg-mint text-left border border-line">
        <x-icon d="M3 7h7v7H3zM14 7h7v7h-7zM8 17h8" :size="22" class="ml-2 text-accent flex-shrink-0" />
        <span class="flex-1 min-w-0 text-right">
            <span class="block text-[11px] text-muted leading-4">المجموعة المفتوحة</span>
            <span class="block font-bold text-accent truncate">{{ $cur?->name ?? 'مفيش مجموعة' }}</span>
        </span>
        @if ($list->count() > 1)<span class="text-xs font-bold text-accent whitespace-nowrap mr-2">بدّل المجموعة ▾</span>@endif
    </button>
    @if ($list->count() > 1)
        <div x-show="open" x-cloak x-on:click.outside="open = false" class="absolute z-50 top-full mt-1 inset-x-0 bg-surface border border-line rounded-btn shadow-lg p-2 max-h-[60vh] overflow-y-auto" role="listbox" aria-label="بدّل المجموعة">
            @if ($list->count() > 6)<input x-model="q" type="search" placeholder="ابحث" class="w-full min-h-[40px] mb-1 rounded-btn border border-pill-line px-2 text-sm" aria-label="ابحث عن مجموعة">@endif
            @foreach ($list as $g)
                <form method="POST" action="{{ route('group.switch') }}" x-show="!q || @js($g->name).indexOf(q) !== -1">
                    @csrf<input type="hidden" name="group_id" value="{{ $g->id }}"><input type="hidden" name="to" value="admin">
                    <button class="w-full text-right min-h-[44px] px-3 rounded-btn text-sm {{ $g->id === $cur?->id ? 'bg-mint font-bold text-accent' : 'hover:bg-paper' }}" role="option" aria-selected="{{ $g->id === $cur?->id ? 'true' : 'false' }}">
                        {{ $g->name }}{{ $g->protected ? ' · محمية' : '' }}</button>
                </form>
            @endforeach
            @if ($u->isOwner())<a href="{{ route('admin.groups') }}" wire:navigate class="block text-center text-sm text-accent min-h-[40px] leading-[40px]">كل المجموعات ‹</a>@endif
        </div>
    @endif
</div>
