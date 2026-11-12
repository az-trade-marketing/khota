{{-- UPDATE-06 W3 sync chip: «✓ متزامن» / «⏳ ٣ مستنية نت» / «⚠ مشكلة — اضغط». Never blocks anything. --}}
@props(['floating' => false])
<div x-data="{ s: { pending: 0, failed: 0, online: navigator.onLine }, ok: false, t: null, open: false }"
     x-on:khota-sync.window="const was = s.pending; s = $event.detail; if (was > 0 && s.pending === 0 && !s.failed) { ok = true; clearTimeout(t); t = setTimeout(() => ok = false, 4000) }"
     x-init="setTimeout(() => window.khotaOutbox && window.khotaOutbox.status(), 0)"
     x-show="s.pending > 0 || s.failed > 0 || ok" x-cloak
     {{ $attributes->merge(['class' => $floating ? 'fixed z-30 top-14 left-2' : 'relative']) }}>
    <button type="button" x-on:click="open = !open; if (s.pending) window.khotaOutbox.flush()" class="h-9 px-3 rounded-full text-[12px] font-bold border flex items-center whitespace-nowrap"
        :class="s.failed ? 'bg-red-soft text-red border-red' : (s.pending ? 'bg-gold-soft text-gold-ink border-gold' : 'bg-mint text-accent border-green')"
        :aria-label="s.failed ? 'مشكلة في المزامنة' : (s.pending ? 'مستني النت' : 'متزامن')"
        x-text="s.failed ? '⚠ مشكلة — اضغط' : (s.pending ? '⏳ ' + window.khotaDigits(s.pending) + ' مستنية نت' : '✓ متزامن')"></button>
    <div x-show="open && (s.failed || s.pending)" x-cloak x-on:click.outside="open = false" class="absolute left-0 top-11 z-40 w-[250px] bg-surface border border-line rounded-[14px] shadow-lg p-3 text-[13px] leading-6">
        <div x-show="s.pending" x-text="'فيه ' + window.khotaDigits(s.pending) + ' حاجة اتعملت من غير نت — هتتبعت لوحدها أول ما النت يرجع.'"></div>
        <div x-show="s.failed" class="mt-1"><span x-text="window.khotaDigits(s.failed) + ' حاجة السيرفر مقبلهاش (يمكن الصلاحية أو اليوم قديم).'"></span>
            <button type="button" class="mt-1 underline font-bold" x-on:click="window.khotaOutbox.clearFailed(); open = false">تمام، امسح التنبيه</button></div>
    </div>
</div>
