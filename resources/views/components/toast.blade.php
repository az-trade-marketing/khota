{{-- Toast / status note (mint bg, deep text, role=status). Dispatch: $this->dispatch('toast', msg: '...') or window event "toast". --}}
<div x-data="{ show: false, msg: '', t: null }"
     @toast.window="msg = $event.detail.msg || $event.detail[0]?.msg || $event.detail; show = true; clearTimeout(t); t = setTimeout(() => show = false, 3500)"
     x-show="show" x-cloak role="status" aria-live="polite"
     class="pointer-events-none fixed z-50 left-4 right-4 bottom-24 lg:bottom-6 lg:left-auto lg:right-auto lg:mx-auto max-w-md bg-mint text-accent rounded-btn px-4 py-3 text-sm font-bold border border-green border-opacity-20"
     style="margin-left: auto; margin-right: auto;" x-text="msg"></div>
