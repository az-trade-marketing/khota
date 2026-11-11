<?php

namespace App\Livewire\Concerns;

use App\Models\User;
use App\Services\InviteService;
use App\Services\PeopleService;
use App\Support\Form;
use App\Support\Phone;
use Illuminate\Validation\ValidationException;

/** Shared create/edit/invite behaviour for Teachers / Parents screens. */
trait ManagesPeople
{
    public bool $showForm = false;

    public bool $showInvite = false;

    public ?int $editing = null;

    public array $f = ['name' => '', 'mobile' => '', 'email' => ''];

    public array $inviteResult = [];

    abstract protected function role(): string;

    public function create(): void
    {
        $this->editing = null;
        $this->f = ['name' => '', 'mobile' => '', 'email' => '', 'is_active' => true];
        $this->resetErrorBag();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $u = User::role($this->role())->findOrFail($id);
        $this->editing = $u->id;
        $this->f = ['name' => $u->name, 'mobile' => $u->mobile, 'email' => $u->email, 'is_active' => $u->is_active];
        $this->resetErrorBag();
        $this->showForm = true;
    }

    public function save(PeopleService $people): void
    {
        $d = Form::normalize($this->f, ['is_active'], ['mobile', 'name', 'email']);
        $this->f = $d;
        $this->validate(['f.name' => 'required|string|max:80', 'f.mobile' => 'required|string|max:20', 'f.email' => 'nullable|email|max:120'], [], ['f.name' => 'الاسم', 'f.mobile' => 'الموبايل']);
        $mobile = Phone::normalize($d['mobile']);
        if (! $mobile) {
            $this->addError('f.mobile', 'رقم الموبايل مش صحيح (رقم مصري ١١ رقم).');

            return;
        }
        $dupe = User::withoutGlobalScopes()->where('mobile', $mobile)->when($this->editing, fn ($q) => $q->where('id', '!=', $this->editing))->first();
        if ($this->editing) {
            if ($dupe) {
                $this->addError('f.mobile', 'الرقم ده مستخدم لحساب تاني ('.$dupe->name.').');

                return;
            }
            User::findOrFail($this->editing)->update(['name' => $d['name'], 'mobile' => $mobile, 'email' => $d['email'] ? mb_strtolower($d['email']) : null, 'is_active' => $d['is_active'] ?? true]);
            $this->showForm = false;
            $this->dispatch('toast', msg: 'اتحفظ ✓');

            return;
        }
        try {
            $r = $people->createWithInvite($d['name'], $mobile, $this->role(), auth()->user(), $d['email'] ?? null);
        } catch (ValidationException $e) {
            $this->addError('f.mobile', collect($e->errors())->flatten()->first());

            return;
        }
        $this->showForm = false;
        $this->inviteResult = ['name' => $r['user']->name, 'url' => $r['invite']['url'], 'wa' => $r['invite']['wa'], 'existing' => ! $r['created']];
        $this->showInvite = true;
    }

    public function reinvite(int $id, InviteService $invites): void
    {
        $u = User::findOrFail($id);
        abort_unless($u->hasRole($this->role()), 404);
        $r = $invites->issue($u, auth()->user(), $u->password_changed_at ? 'reset' : 'invite');
        $this->inviteResult = ['name' => $u->name, 'url' => $r['url'], 'wa' => $r['wa'], 'existing' => true];
        $this->showInvite = true;
    }
}
