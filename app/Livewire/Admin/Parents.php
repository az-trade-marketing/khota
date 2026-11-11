<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\ManagesPeople;
use App\Livewire\Concerns\WithListing;
use App\Models\User;
use App\Support\Ar;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin', ['title' => 'أولياء الأمور'])]
class Parents extends Component
{
    use ManagesPeople, WithListing;

    protected function role(): string
    {
        return 'parent';
    }

    public function mount(): void
    {
        abort_unless(auth()->user()->can('guardians.manage'), 403);
    }

    public function render()
    {
        $q = User::role('parent')->with($this->role() === 'teacher' ? ['halaqat'] : ['guardianOf']);
        if ($this->search !== '') {
            $s = Ar::toWestern($this->search);
            $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('mobile', 'like', '%'.ltrim(preg_replace('/\D/', '', $s), '0').'%'));
        }

        return view('livewire.admin.people', [
            'rows' => $this->applySort($q, ['name', 'last_login_at'], 'name')->paginate(20),
            'kind' => $this->role(), 'newLabel' => '+ ولي أمر جديد',
        ]);
    }
}
