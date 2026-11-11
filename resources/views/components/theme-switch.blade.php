@props(['dark' => false])
@php($cur = \App\Support\Theme::current())
<form method="POST" action="{{ route('prefs.theme') }}" {{ $attributes->merge(['class' => 'flex']) }} x-data
      x-on:submit="const t = $event.submitter.value; try { localStorage.setItem('khota-theme', t) } catch (e) {} if (t === 'auto') document.documentElement.removeAttribute('data-theme'); else document.documentElement.setAttribute('data-theme', t)">
    @csrf
    @foreach (\App\Support\Theme::OPTIONS as $k => $l)
        <button name="theme" value="{{ $k }}" class="flex-1 min-h-[44px] px-2 text-sm font-bold rounded-btn ml-1 border {{ $cur === $k ? ($dark ? 'bg-white bg-opacity-20 text-white border-transparent' : 'bg-deep text-on-deep border-deep') : ($dark ? 'text-white border-white border-opacity-30' : 'bg-surface border-pill-line') }}" aria-pressed="{{ $cur === $k ? 'true' : 'false' }}">{{ $l }}</button>
    @endforeach
</form>
