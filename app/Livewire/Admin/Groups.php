<?php

namespace App\Livewire\Admin;

use App\Models\Group;
use App\Models\User;
use App\Services\Brand;
use App\Services\InviteService;
use App\Services\PeopleService;
use App\Support\Ar;
use App\Support\GroupContext;
use App\Support\Phone;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * UPDATE-02 W2 «المجموعات» (platform owner only): every group with its counts and storage, create a group + its
 * manager (invite link), rename / type / storage quota, suspend / activate, enter a group, and a fresh login link for
 * members who never used their temporary password.
 */
#[Layout('layouts.admin', ['title' => 'المجموعات'])]
class Groups extends Component
{
    public array $f = ['type' => 'family', 'name' => '', 'area' => '', 'manager_name' => '', 'manager_mobile' => ''];

    public ?int $editing = null;

    public array $e = [];

    public ?int $open = null;

    public ?array $inviteResult = null;

    public bool $showInvite = false;

    public function mount(): void
    {
        abort_unless(auth()->user()->isOwner(), 403);
    }

    public function create(PeopleService $people): void
    {
        abort_unless(auth()->user()->isOwner(), 403);
        $this->validate([
            'f.type' => 'required|in:family,mosque,dar', 'f.name' => 'required|string|max:120|unique:groups,name', 'f.area' => 'nullable|string|max:120',
            'f.manager_name' => 'required|string|max:80', 'f.manager_mobile' => 'required|string|max:20',
        ], ['f.name.unique' => 'فيه مجموعة بنفس الاسم.'], ['f.name' => 'اسم المجموعة', 'f.manager_name' => 'اسم المسؤول', 'f.manager_mobile' => 'موبايل المسؤول']);
        $owner = auth()->user();
        $r = DB::transaction(function () use ($people, $owner) {
            $g = Group::create(['type' => $this->f['type'], 'name' => trim($this->f['name']), 'area' => $this->f['area'] ?: null, 'created_by' => $owner->id]);
            activity('groups')->causedBy($owner)->performedOn($g)->log('group created');

            return GroupContext::run($g->id, fn () => $people->createWithInvite($this->f['manager_name'], $this->f['manager_mobile'], 'admin', $owner) + ['group' => $g]);
        });
        $this->inviteResult = ['name' => $r['user']->name, 'url' => $r['invite']['url'], 'wa' => $r['invite']['wa'], 'existing' => ! $r['created']];
        $this->showInvite = true;
        $this->f = ['type' => 'family', 'name' => '', 'area' => '', 'manager_name' => '', 'manager_mobile' => ''];
    }

    public array $rejectReason = [];

    public ?string $replyWa = null;

    /** UPDATE-02 W3: approve a public request → group + manager invite (the invite's wa.me IS the reply to the requester). */
    public function approve(int $id, PeopleService $people): void
    {
        abort_unless(auth()->user()->isOwner(), 403);
        $req = DB::table('group_requests')->where('id', $id)->where('status', 'pending')->first() ?? abort(404);
        $name = $req->name;
        if (Group::where('name', $name)->exists()) {
            $name .= ' — '.($req->area ?: Ar::digits($req->id));
        }
        $owner = auth()->user();
        $r = DB::transaction(function () use ($req, $name, $owner, $people) {
            $g = Group::create(['type' => $req->type, 'name' => $name, 'area' => $req->area, 'created_by' => $owner->id]);
            $res = GroupContext::run($g->id, fn () => $people->createWithInvite($req->manager_name, $req->manager_mobile, 'admin', $owner));
            DB::table('group_requests')->where('id', $req->id)->update(['status' => 'approved', 'group_id' => $g->id, 'decided_by' => $owner->id, 'decided_at' => now(), 'updated_at' => now()]);
            activity('group_requests')->causedBy($owner)->performedOn($g)->withProperties(['request' => $req->id])->log('group request approved');

            return $res;
        });
        $this->inviteResult = ['name' => $r['user']->name, 'url' => $r['invite']['url'], 'wa' => $r['invite']['wa'], 'existing' => ! $r['created']];
        $this->showInvite = true;
    }

    public function reject(int $id): void
    {
        abort_unless(auth()->user()->isOwner(), 403);
        $reason = trim((string) ($this->rejectReason[$id] ?? ''));
        if (mb_strlen($reason) < 3) {
            $this->addError('rejectReason.'.$id, 'اكتب السبب (هيوصل للي طلب).');

            return;
        }
        $req = DB::table('group_requests')->where('id', $id)->where('status', 'pending')->first() ?? abort(404);
        DB::table('group_requests')->where('id', $id)->update(['status' => 'rejected', 'reason' => mb_substr($reason, 0, 300), 'decided_by' => auth()->id(), 'decided_at' => now(), 'updated_at' => now()]);
        activity('group_requests')->causedBy(auth()->user())->withProperties(['request' => $id])->log('group request rejected');
        $text = "السلام عليكم {$req->manager_name}،\nبخصوص طلب مجموعة «{$req->name}» في «".Brand::name()."»: للأسف مش هنقدر نفتحها دلوقتي.\nالسبب: {$reason}\nممكن تبعت طلب جديد من: ".route('group-request.show');
        $this->replyWa = ($n = Phone::wa($req->manager_mobile)) ? 'https://wa.me/'.$n.'?text='.rawurlencode($text) : null;
    }

    public function edit(int $id): void
    {
        $g = Group::findOrFail($id);
        $this->editing = $g->id;
        $this->e = ['name' => $g->name, 'type' => $g->type, 'area' => $g->area, 'quota' => (int) round($g->storage_quota_mb / 1024 * 10) / 10];
    }

    public function saveEdit(): void
    {
        abort_unless(auth()->user()->isOwner(), 403);
        $this->validate(['e.name' => 'required|string|max:120|unique:groups,name,'.$this->editing, 'e.type' => 'required|in:family,mosque,dar',
            'e.quota' => 'required|numeric|min:0.1|max:500'], [], ['e.name' => 'اسم المجموعة', 'e.quota' => 'المساحة']);
        $g = Group::findOrFail($this->editing);
        $old = $g->only(['name', 'type', 'area', 'storage_quota_mb']);
        $g->update(['name' => trim($this->e['name']), 'type' => $this->e['type'], 'area' => $this->e['area'] ?: null, 'storage_quota_mb' => (int) round($this->e['quota'] * 1024)]);
        activity('groups')->causedBy(auth()->user())->performedOn($g)->withProperties(['old' => $old, 'new' => $g->only(array_keys($old))])->log('group changed');
        $this->editing = null;
        $this->dispatch('toast', msg: 'اتحفظت ✓');
    }

    public function toggleStatus(int $id): void
    {
        abort_unless(auth()->user()->isOwner(), 403);
        $g = Group::findOrFail($id);
        $g->update(['status' => $g->status === 'active' ? 'suspended' : 'active']);
        activity('groups')->causedBy(auth()->user())->performedOn($g)->withProperties(['status' => $g->status])->log('group status changed');
    }

    /** A new one-time login link for a member who never used the temporary password (or whose temp password expired). */
    public function reissue(int $userId, InviteService $inv): void
    {
        abort_unless(auth()->user()->isOwner(), 403);
        $u = User::withoutGlobalScopes()->findOrFail($userId);
        abort_unless($u->must_change_password && ! $u->last_login_at, 422);
        $r = $inv->issue($u, auth()->user(), 'invite');
        $this->inviteResult = ['name' => $u->name, 'url' => $r['url'], 'wa' => $r['wa'], 'existing' => true];
        $this->showInvite = true;
    }

    public function render()
    {
        $groups = Group::orderBy('id')->get();
        $stats = [];
        foreach ($groups as $g) {
            $members = $g->memberIds();
            $stats[$g->id] = [
                'members' => count($members),
                'children' => DB::table('child_group')->where('group_id', $g->id)->count(),
                'storage' => (int) DB::table('home_recordings')->whereIn('child_id', DB::table('child_group')->where('group_id', $g->id)->select('child_id'))->sum('size_bytes'),
                'managers' => User::withoutGlobalScopes()->whereIn('id', DB::table('model_has_roles')->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
                    ->where('model_has_roles.team_id', $g->id)->where('roles.name', 'admin')->select('model_id'))->pluck('name')->all(),
            ];
        }
        $pending = $this->open ? User::withoutGlobalScopes()->whereIn('id', Group::find($this->open)?->memberIds() ?? [])
            ->where('must_change_password', true)->whereNull('last_login_at')->orderBy('name')->get(['id', 'name', 'temp_password_expires_at']) : collect();

        $requests = DB::table('group_requests')->where('status', 'pending')->orderBy('id')->get();

        return view('livewire.admin.groups', compact('groups', 'stats', 'pending', 'requests'));
    }
}
