<?php

namespace App\Livewire\Owner;

use App\Livewire\Concerns\WithListing;
use App\Models\User;
use App\Support\Ar;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * UPDATE-07 W0 «كل المستخدمين» (platform owner only): every account across ALL groups + individual accounts — never
 * depends on the active group. Search by name / mobile / e-mail; filters: group, role, individual, adult «أنا»
 * record, never logged in, password change pending, suspended.
 */
#[Layout('layouts.admin', ['title' => 'كل المستخدمين'])]
class Users extends Component
{
    use WithListing;

    #[Url(except: 0)]
    public int $group = 0;

    #[Url(except: '')]
    public string $role = '';

    #[Url(except: '')]
    public string $only = ''; // individual | self | never | forced | suspended

    public function mount(): void
    {
        abort_unless(auth()->user()->isOwner(), 403);
    }

    public function updated(string $p): void
    {
        if (in_array($p, ['group', 'role', 'only'], true)) {
            $this->resetPage();
        }
    }

    public static function query(string $search, int $group, string $role, string $only)
    {
        $q = User::withoutGlobalScopes()->select('users.*');
        if (trim($search) !== '') {
            $s = Ar::toWestern(trim($search));
            $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('mobile', 'like', '%'.ltrim($s, '0').'%')->orWhere('email', 'like', "%$s%"));
        }
        $roles = fn ($team = null, $name = null) => DB::table('model_has_roles')->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('model_type', User::class)->when($team !== null, fn ($w) => $w->where('model_has_roles.team_id', $team))
            ->when($name, fn ($w) => $w->where('roles.name', $name))->select('model_id');
        if ($group) {
            $kids = DB::table('child_group')->where('group_id', $group)->select('child_id');
            $q->where(fn ($w) => $w->whereIn('users.id', $roles($group))->orWhereIn('users.id', DB::table('guardians')->whereIn('child_id', $kids)->select('user_id')));
        }
        if ($role !== '') {
            $q->whereIn('users.id', $roles(null, $role));
        }
        match ($only) {
            // signed up alone: owns an individual group and is not a member of any real group
            'individual' => $q->whereIn('users.id', DB::table('groups')->where('type', 'individual')->whereNotNull('created_by')->select('created_by'))
                ->whereNotIn('users.id', DB::table('model_has_roles')->join('groups', 'groups.id', '=', 'model_has_roles.team_id')->where('model_type', User::class)
                    ->where('groups.type', '!=', 'individual')->select('model_id')),
            'self' => $q->whereIn('users.id', DB::table('children')->whereNotNull('self_user_id')->whereNull('deleted_at')->select('self_user_id')),
            'never' => $q->whereNull('last_login_at'),
            'forced' => $q->where('must_change_password', true),
            'suspended' => $q->where('is_active', false),
            default => null,
        };

        return $q;
    }

    public function render()
    {
        $rows = $this->applySort(self::query($this->search, $this->group, $this->role, $this->only), ['name', 'last_login_at', 'created_at'], 'name')->paginate(25);
        $ids = $rows->pluck('id')->all();
        $memberships = DB::table('model_has_roles')->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->leftJoin('groups', 'groups.id', '=', 'model_has_roles.team_id')
            ->where('model_type', User::class)->whereIn('model_id', $ids ?: [0])
            ->get(['model_id', 'roles.name as role', 'model_has_roles.team_id', 'groups.name as gname', 'groups.type as gtype'])->groupBy('model_id');
        $kids = DB::table('guardians')->whereIn('user_id', $ids ?: [0])->selectRaw('user_id, count(*) n')->groupBy('user_id')->pluck('n', 'user_id');

        return view('livewire.owner.users', [
            'rows' => $rows, 'memberships' => $memberships, 'kids' => $kids,
            'groups' => DB::table('groups')->orderByRaw("type = 'individual'")->orderBy('name')->get(['id', 'name', 'type']),
            'total' => User::withoutGlobalScopes()->count(),
        ]);
    }
}
