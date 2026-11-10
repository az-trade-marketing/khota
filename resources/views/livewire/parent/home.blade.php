<div class="space-y-3">
    <h1 class="text-xl font-bold">أولادي</h1>
    @forelse ($children as $c)
        <a href="{{ route('app.map', $c) }}" class="flex items-center bg-white rounded-card p-4 border border-line">
            <span class="w-11 h-11 rounded-full bg-gold text-deep flex items-center justify-center font-bold text-lg ml-3">{{ $c->initial() }}</span>
            <span class="flex-1"><span class="block font-bold">{{ $c->name }}</span><span class="block text-xs text-muted">{{ $c->subtitle() }}</span></span>
        </a>
    @empty
        <div class="bg-white rounded-card p-4 text-sm text-muted">مفيش أطفال مربوطين بحسابك. كلم إدارة الدار.</div>
    @endforelse
</div>
