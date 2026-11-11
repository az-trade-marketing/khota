@props(['dark' => false])
{{-- UPDATE-02 W2: active group switcher (shown when the user can enter more than one group) --}}
@auth
    @php($ids = \App\Support\GroupContext::groupsFor(auth()->user()))
    @if (count($ids) > 1)
        @php($groups = \App\Models\Group::whereIn('id', $ids)->orderBy('name')->get(['id', 'name', 'type']))
        <form method="POST" action="{{ route('group.switch') }}" {{ $attributes->merge(['class' => 'block']) }}>
            @csrf
            <label class="block text-xs mb-1 {{ $dark ? 'text-on-deep opacity-80' : 'text-muted' }}" for="group-switch">المجموعة</label>
            <select id="group-switch" name="group_id" onchange="this.form.submit()"
                class="w-full min-h-[44px] rounded-btn border border-pill-line bg-surface text-ink px-2 text-sm font-bold">
                @foreach ($groups as $g)
                    <option value="{{ $g->id }}" @selected($g->id === \App\Support\GroupContext::id())>{{ \App\Models\Group::WORDS[$g->type]['icon'] ?? '' }} {{ $g->name }}</option>
                @endforeach
            </select>
            <noscript><button class="mt-1 text-sm font-bold">غيّر</button></noscript>
        </form>
    @endif
@endauth
