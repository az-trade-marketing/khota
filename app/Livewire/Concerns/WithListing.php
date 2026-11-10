<?php

namespace App\Livewire\Concerns;

use App\Support\Ar;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

/** One list behaviour for every admin index: search (Arabic-normalised), 20 rows/page, sort. */
trait WithListing
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $sort = '';

    public function paginationView()
    {
        return 'vendor.pagination.khota';
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    protected function needle(): string
    {
        return Ar::normalize($this->search);
    }

    public function sortBy(string $col): void
    {
        $this->sort = $this->sort === $col ? '-'.$col : $col;
    }

    protected function applySort($q, array $allowed, string $default)
    {
        $s = $this->sort ?: $default;
        $desc = str_starts_with($s, '-');
        $col = ltrim($s, '-');

        return in_array($col, $allowed, true) ? $q->orderBy($col, $desc ? 'desc' : 'asc') : $q;
    }
}
