<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\WithListing;
use App\Models\User;
use App\Services\InviteService;
use App\Support\Ar;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin', ['title' => 'المستخدمين والصلاحيات'])]
class Users extends Component
{
    use WithListing;

    public ?int $editing = null;

    public bool $showForm = false;

    public array $roles = [];

    public bool $showInvite = false;

    public array $inviteResult = [];

    public function mount(): void
    {
        abort_unless(auth()->user()->can('users.manage'), 403);
    }

    public function edit(int $id): void
    {
        $u = User::findOrFail($id);
        $this->editing = $u->id;
        $this->roles = $u->getRoleNames()->all();
        $this->showForm = true;
    }

    public function save(): void
    {
        $u = User::findOrFail($this->editing);
        $allowed = ['admin', 'supervisor', 'teacher', 'parent'];
        $new = array_values(array_intersect($this->roles, $allowed));
        if (! auth()->user()->hasRole('owner')) {
            $new = array_values(array_diff($new, ['admin'])); // only the owner grants/revokes admin
            if ($u->hasRole('admin')) {
                $new[] = 'admin';
            }
        }
        if ($u->hasRole('owner')) {
            $new[] = 'owner';
        }
        $old = $u->getRoleNames()->all();
        $u->syncRoles(array_unique($new));
        activity('users')->causedBy(auth()->user())->performedOn($u)->withProperties(['old' => $old, 'new' => $u->getRoleNames()->all()])->log('roles changed');
        $this->showForm = false;
        $this->dispatch('toast', msg: 'اتحفظت الصلاحيات ✓');
    }

    public function reset_(int $id, InviteService $inv): void
    {
        $u = User::findOrFail($id);
        $r = $inv->issue($u, auth()->user(), 'reset');
        $this->inviteResult = ['name' => $u->name, 'url' => $r['url'], 'wa' => $r['wa'], 'existing' => true];
        $this->showInvite = true;
    }

    public function render()
    {
        $q = User::query()->with('roles');
        if ($this->search !== '') {
            $s = Ar::toWestern($this->search);
            $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('mobile', 'like', "%$s%")->orWhere('email', 'like', "%$s%"));
        }

        return view('livewire.admin.users', ['rows' => $this->applySort($q, ['name', 'last_login_at'], 'name')->paginate(20)]);
    }
}
