{{-- UPDATE-05 W5 temporary password, shown ONCE (shared: group «المستخدمين» + owner user page). The Livewire host owns `tempResult`. --}}
@props(['r' => []])
@if ($r)
        {{-- UPDATE-05 W5: shown ONCE --}}
        <div class="fixed inset-0 z-40 bg-ink bg-opacity-40" wire:click="$set('tempResult', [])"></div>
        <div role="dialog" aria-modal="true" aria-label="كلمة سر مؤقتة" class="fixed bottom-0 inset-x-0 z-50 bg-surface rounded-t-2xl p-5 max-w-[560px] mx-auto space-y-3" x-data="{ copied: false }">
            <div class="font-bold text-lg">كلمة سر مؤقتة لـ{{ $r['name'] }}</div>
            <div class="text-center text-[30px] font-bold tracking-widest bg-paper rounded-btn py-3 select-all" dir="ltr">{{ $r['pw'] }}</div>
            <div class="text-sm text-muted leading-6">بتظهر مرة واحدة بس. صالحة ٧ أيام، وأول ما يدخل بيها هيختار كلمة سر جديدة.</div>
            <div class="flex">
                <button type="button" class="flex-1 min-h-[52px] rounded-btn border-2 border-accent text-accent font-bold" x-on:click="navigator.clipboard && navigator.clipboard.writeText(@js($r['pw'])).then(() => copied = true)" x-text="copied ? 'اتنسخت ✓' : 'انسخ'"></button>
                @if ($r['wa'])<a href="{{ $r['wa'] }}" target="_blank" rel="noopener" class="flex-1 mr-2 min-h-[52px] rounded-btn bg-green text-white font-bold flex items-center justify-center">ابعتها واتساب</a>@endif
            </div>
            <button type="button" class="w-full min-h-[48px] text-muted" wire:click="$set('tempResult', [])">تمام</button>
        </div>
@endif
