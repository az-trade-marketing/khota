{{-- UPDATE-07 W5: earned medals (small) + the next one with its progress → «كل الأوسمة والشهادات» --}}
@props(['child'])
@php($got = \Illuminate\Support\Facades\DB::table('child_medals')->where('child_id', $child->id)->orderBy('awarded_at')->pluck('medal_key')->all())
@php($cat = \App\Services\Kid\MedalService::catalogue())
@php($certs = \Illuminate\Support\Facades\DB::table('certificates')->where('child_id', $child->id)->whereNull('revoked_at')->count())
<a href="{{ route('app.medals', $child) }}" wire:navigate {{ $attributes->merge(['class' => 'block bg-surface rounded-card border border-line p-3']) }}>
    <div class="flex items-center">
        <span class="font-bold flex-1">أوسمة {{ explode(' ', $child->name)[0] }} <span class="text-muted font-normal text-sm">({{ ar(count($got)) }} من {{ ar(count(array_filter($cat, fn ($m) => $m['enabled']))) }}{{ $certs ? ' · '.ar($certs).' شهادة' : '' }})</span></span>
        <span class="text-accent text-sm font-bold">كل الأوسمة ‹</span>
    </div>
    <div class="flex items-end mt-2 -mx-1 overflow-hidden">
        @forelse (array_slice($got, -6) as $k)
            @if (isset($cat[$k]))<span class="mx-1" title="{{ $cat[$k]['name'] }}"><x-medal :m="$cat[$k]" :size="40" /></span>@endif
        @empty
            <span class="text-sm text-muted mx-1">أول وسام: «{{ $cat['first_step']['name'] ?? 'أول خطوة' }}» — {{ $cat['first_step']['desc'] ?? '' }}</span>
        @endforelse
    </div>
</a>
