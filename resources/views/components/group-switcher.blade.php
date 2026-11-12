@props(['dark' => false])
{{-- UPDATE-02 W2: active group switcher (shown when the user can enter more than one group) --}}
@auth
    @php($ids = \App\Support\GroupContext::groupsFor(auth()->user()))
    {{-- UPDATE-04 W4: a member's private «ملفي أنا» group is reached through the «أنا» chip, never listed as a group --}}
    @php($ids = \App\Services\Individual\IndividualAccount::isMemberSelf(auth()->user()) ? array_values(array_diff($ids, [\App\Services\Individual\IndividualAccount::personalGroupId(auth()->user())])) : $ids)
    @if (count($ids) > 1)
        @php($groups = \App\Models\Group::whereIn('id', $ids)->orderBy('name')->get(['id', 'name', 'type']))
        <form method="POST" action="{{ route('group.switch') }}" {{ $attributes->merge(['class' => 'block']) }}>
            @csrf
            <label class="block text-xs mb-1 {{ $dark ? 'text-on-deep opacity-80' : 'text-muted' }}" for="group-switch">المجموعة</label>
            <select id="group-switch" name="group_id" onchange="this.form.submit()"
                class="w-full min-h-[44px] rounded-btn border border-pill-line bg-surface text-ink px-2 text-sm font-bold">
                @foreach ($groups as $g)
                    <option value="{{ $g->id }}" @selected($g->id === \App\Support\GroupContext::id() || ($g->id === \App\Services\Individual\IndividualAccount::mainGroupId(auth()->user()) && ! in_array(\App\Support\GroupContext::id(), $ids, true)))>{{ \App\Models\Group::WORDS[$g->type]['icon'] ?? '' }} {{ $g->name }}</option>
                @endforeach
            </select>
            <noscript><button class="mt-1 text-sm font-bold">غيّر</button></noscript>
        </form>
    @endif
@endauth
