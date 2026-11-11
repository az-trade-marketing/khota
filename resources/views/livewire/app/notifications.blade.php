<div class="space-y-3">
    <div class="flex items-center justify-between"><h1 class="text-xl font-bold">التنبيهات</h1><button type="button" wire:click="readAll" class="text-sm text-accent font-bold min-h-[48px]">علّم الكل مقروء</button></div>
    <div class="bg-surface rounded-card divide-y divide-line">
        @forelse ($rows as $n)
            <button type="button" wire:click="open('{{ $n->id }}')" class="w-full text-right p-3 flex items-start {{ $n->read_at ? '' : 'bg-mint' }}">
                <span class="w-2 h-2 rounded-full mt-2 ml-2 flex-shrink-0 {{ $n->read_at ? 'bg-transparent' : 'bg-green' }}"></span>
                <span class="flex-1"><span class="block text-sm">{{ $n->data['text'] ?? '' }}</span><span class="block text-xs text-muted">{{ \App\Support\Ar::date($n->created_at) }} {{ \App\Support\Ar::time($n->created_at) }}</span></span>
            </button>
        @empty
            <div class="p-4 text-base text-muted">مفيش تنبيهات جديدة. هنا هيوصلك لو طفل متأخر عن هدفه أو فيه تسجيل من البيت محتاج يتراجع.</div>
        @endforelse
    </div>
    {{ $rows->links() }}
</div>
