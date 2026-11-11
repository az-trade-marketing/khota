@if ($paginator->hasPages())
<nav role="navigation" aria-label="الصفحات" class="flex items-center justify-between text-sm">
    @if ($paginator->onFirstPage())
        <span class="min-h-[44px] px-4 flex items-center rounded-btn border border-line text-muted opacity-50">السابق</span>
    @else
        <button type="button" wire:click="previousPage('{{ $paginator->getPageName() }}')" class="min-h-[44px] px-4 rounded-btn border border-pill-line bg-surface">السابق</button>
    @endif
    <span class="text-muted">صفحة {{ \App\Support\Ar::digits($paginator->currentPage()) }} من {{ \App\Support\Ar::digits($paginator->lastPage()) }} · {{ \App\Support\Ar::digits($paginator->total()) }} سجل</span>
    @if ($paginator->hasMorePages())
        <button type="button" wire:click="nextPage('{{ $paginator->getPageName() }}')" class="min-h-[44px] px-4 rounded-btn border border-pill-line bg-surface">التالي</button>
    @else
        <span class="min-h-[44px] px-4 flex items-center rounded-btn border border-line text-muted opacity-50">التالي</span>
    @endif
</nav>
@endif
