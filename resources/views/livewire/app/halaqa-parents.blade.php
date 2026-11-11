<div class="space-y-3">
    <h1 class="text-xl font-bold">أولياء أمور حلقتي</h1>
    <p class="text-xs text-muted">ولي أمر نسي كلمة السر؟ اعمله لينك جديد (٧٢ ساعة، مرة واحدة) وابعته على واتساب.</p>
    @if ($result)
        <div class="bg-mint rounded-card p-3 space-y-2" role="status">
            <div class="text-sm">لينك جديد لـ <b>{{ $result['name'] }}</b></div>
            @if ($result['wa'])<a href="{{ $result['wa'] }}" target="_blank" rel="noopener" class="flex items-center justify-center min-h-[48px] rounded-btn bg-green text-white font-bold">ابعت على واتساب</a>@endif
        </div>
    @endif
    <div class="bg-surface rounded-card divide-y divide-line">
        @foreach ($rows as $u)
            <div class="flex items-center p-3 text-sm">
                <span class="flex-1"><b>{{ $u->name }}</b><span class="block text-xs text-muted">{{ $u->guardianOf->pluck('name')->implode('، ') }}</span></span>
                <button type="button" wire:click="link({{ $u->id }})" class="min-h-[48px] px-3 rounded-btn border border-accent text-accent text-xs font-bold">لينك دخول جديد</button>
            </div>
        @endforeach
    </div>
</div>
