@props(['r'])
<x-modal show="showInvite" title="لينك الدخول">
    @if ($r)
        <div class="space-y-3">
            <p class="text-sm leading-6">ابعت اللينك ده لـ <strong>{{ $r['name'] }}</strong> عشان يختار كلمة السر. صالح ٧٢ ساعة ولمرة واحدة.
                @if (!empty($r['existing']))<br><span class="text-gold-ink">الرقم ده كان مسجل — اتعمل لينك جديد والقديم اتلغى.</span>@endif</p>
            @if ($r['wa'])
                <a href="{{ $r['wa'] }}" target="_blank" rel="noopener" class="flex items-center justify-center min-h-[48px] rounded-btn bg-green text-white font-bold">ابعت على واتساب</a>
            @endif
            <div x-data="{ copied: false }" class="flex">
                <input readonly value="{{ $r['url'] }}" dir="ltr" class="flex-1 min-h-[44px] rounded-btn border border-line px-2 text-xs" x-ref="u" aria-label="اللينك">
                <button type="button" class="mr-2 min-h-[44px] px-3 rounded-btn border border-accent text-accent text-sm font-bold" @click="$refs.u.select(); document.execCommand('copy'); copied = true" x-text="copied ? 'اتنسخ ✓' : 'نسخ'"></button>
            </div>
        </div>
    @endif
</x-modal>
