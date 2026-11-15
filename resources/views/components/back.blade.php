{{-- UPDATE-08 W0 «رجوع» (44 px, top-start): history-aware (same as Android back), falls back to the home screen --}}
@props(['home' => route('home')])
<button type="button" {{ $attributes->merge(['class' => 'w-11 h-11 rounded-[14px] bg-surface border border-line flex items-center justify-center flex-shrink-0']) }} aria-label="رجوع"
        x-data x-on:click="if (history.length > 1 && document.referrer && new URL(document.referrer).origin === location.origin) history.back(); else if (window.Livewire && Livewire.navigate) Livewire.navigate(@js($home)); else location.href = @js($home)">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
</button>
