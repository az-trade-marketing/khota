<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\WithListing;
use App\Models\Halaqa;
use App\Models\User;
use App\Services\InviteService;
use App\Support\Ar;
use App\Support\GroupContext;
use App\Support\Protection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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
        // UPDATE-02 W2: a group manager may only issue a password link to accounts that belong to THIS group alone
        $target = User::findOrFail($id);
        abort_unless(auth()->user()->isOwner() || count(GroupContext::groupsFor($target)) <= 1, 403, 'الحساب ده في مجموعة تانية كمان — صاحبه يغيّر كلمة السر بنفسه.');
        $u = User::findOrFail($id);
        $r = $inv->issue($u, auth()->user(), 'reset');
        $this->inviteResult = ['name' => $u->name, 'url' => $r['url'], 'wa' => $r['wa'], 'existing' => true];
        $this->showInvite = true;
    }

    /** UPDATE-03 W4: invite link for individual learners («ابدأ لوحدك») to join THIS group with their whole record. Rotating kills the old one. */
    public function rotateJoin(): void
    {
        abort_unless(auth()->user()->can('users.manage'), 403);
        $g = GroupContext::group() ?? abort(404);
        abort_if($g->type === 'individual', 422);
        $g->update(['join_token' => Str::random(32)]);
        activity('groups')->causedBy(auth()->user())->performedOn($g)->log('join link rotated');
    }

    /** UPDATE-02 W2: remove a member from THIS group (roles in the group + guardian links to the group's children). History is kept. */
    public function removeFromGroup(int $id): void
    {
        abort_unless(auth()->user()->can('users.manage'), 403);
        $gid = GroupContext::id();
        $u = User::findOrFail($id);
        abort_if($u->id === auth()->id() || $u->isOwner() || ! $gid, 422);
        abort_if($u->protected && Protection::enforcing(), 422);
        $old = $u->getRoleNames()->all();
        $u->syncRoles([]);
        $kids = DB::table('child_group')->where('group_id', $gid)->pluck('child_id');
        DB::table('guardians')->where('user_id', $u->id)->whereIn('child_id', $kids)->delete();
        DB::table('halaqa_responsibles')->where('user_id', $u->id)->whereIn('halaqa_id', DB::table('halaqat')->where('group_id', $gid)->select('id'))->delete();
        Halaqa::where('teacher_id', $u->id)->update(['teacher_id' => null]);
        activity('groups')->causedBy(auth()->user())->performedOn($u)->withProperties(['group' => $gid, 'old_roles' => $old])->log('member removed from group');
        $this->dispatch('toast', msg: 'اتشال من المجموعة ✓ (السجل محفوظ)');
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
