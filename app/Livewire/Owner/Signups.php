<?php

namespace App\Livewire\Owner;

use App\Models\Group;
use App\Models\User;
use App\Services\Individual\OpenSignup;
use App\Services\Notify\Notifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * UPDATE-08 W3 «تسجيلات جديدة» (platform owner): every self sign-up (no approval) with type, group, contact, created,
 * activity; actions: WhatsApp the person, mark reviewed, note, suspend the account / close the group (reason, audit, user
 * notified). Pending requests from the old «اطلب مجموعة» flow are listed too (approve them in «كل المجموعات»).
 */
#[Layout('layouts.admin', ['title' => 'تسجيلات جديدة'])]
class Signups extends Component
{
    use WithPagination;

    #[Url(except: 'new')]
    public string $show = 'new';  // new | all

    public ?int $noteFor = null;

    public string $note = '';

    public string $reason = '';

    public ?int $closing = null;

    public function mount(): void
    {
        abort_unless(auth()->user()->isOwner(), 403);
    }

    private function row(int $id): object
    {
        abort_unless(auth()->user()->isOwner(), 403);

        return DB::table('signups')->where('id', $id)->first() ?? abort(404);
    }

    public function reviewed(int $id): void
    {
        $s = $this->row($id);
        DB::table('signups')->where('id', $s->id)->update(['status' => 'reviewed', 'reviewed_by' => auth()->id(), 'reviewed_at' => now(), 'updated_at' => now()]);
        activity('signups')->causedBy(auth()->user())->withProperties(['signup' => $s->id])->log('sign-up reviewed');
    }

    public function saveNote(): void
    {
        $s = $this->row((int) $this->noteFor);
        DB::table('signups')->where('id', $s->id)->update(['note' => mb_substr(trim($this->note), 0, 1000) ?: null, 'updated_at' => now()]);
        activity('signups')->causedBy(auth()->user())->withProperties(['signup' => $s->id])->log('sign-up note');
        [$this->noteFor, $this->note] = [null, ''];
    }

    /** suspend the account (+ close its group when he created it) — reason required, audited, the person notified */
    public function close(int $id): void
    {
        $s = $this->row($id);
        $this->validate(['reason' => 'required|string|min:3|max:300'], [], ['reason' => 'السبب']);
        $u = User::withoutGlobalScopes()->find($s->user_id);
        abort_if(! $u || $u->isOwner(), 422);
        $u->forceFill(['is_active' => false, 'remember_token' => Str::random(60)])->save();
        $u->setPref('force_logout_at', time());
        if ($s->group_id && ($g = Group::find($s->group_id)) && (int) $g->created_by === (int) $u->id && ! $g->protected) {
            $g->update(['status' => 'suspended']);
        }
        DB::table('signups')->where('id', $s->id)->update(['status' => 'closed', 'note' => trim(($s->note ? $s->note."\n" : '').'اتقفل: '.$this->reason),
            'reviewed_by' => auth()->id(), 'reviewed_at' => now(), 'updated_at' => now()]);
        activity('signups')->causedBy(auth()->user())->performedOn($u)->withProperties(['signup' => $s->id, 'reason' => $this->reason])->log('sign-up closed');
        app(Notifier::class)->notice($u, 'حسابك اتقفل — خُطى', 'حسابك في «خُطى» اتقفل. السبب: '.$this->reason."\nللاستفسار ردّ على الرسالة دي.");
        [$this->closing, $this->reason] = [null, ''];
        $this->dispatch('toast', msg: 'اتقفل الحساب ✓');
    }

    public function render()
    {
        $q = DB::table('signups')->leftJoin('users', 'users.id', '=', 'signups.user_id')->leftJoin('groups', 'groups.id', '=', 'signups.group_id')
            ->when($this->show === 'new', fn ($w) => $w->where('signups.status', 'new'))
            ->orderByDesc('signups.id')->select('signups.*', 'users.name as uname', 'users.last_login_at', 'users.is_active', 'groups.name as gname', 'groups.status as gstatus');
        $rows = $q->paginate(20);
        $gids = $rows->pluck('group_id')->filter()->push(0);
        $kids = DB::table('child_group')->whereIn('group_id', $gids)->selectRaw('group_id, count(*) n')->groupBy('group_id')->pluck('n', 'group_id');
        $recs = DB::table('recitations')->whereIn('group_id', $gids)->selectRaw('group_id, count(*) n')->groupBy('group_id')->pluck('n', 'group_id');

        return view('livewire.owner.signups', ['rows' => $rows, 'kids' => $kids, 'recs' => $recs, 'types' => OpenSignup::TYPES,
            'newCount' => DB::table('signups')->where('status', 'new')->count(),
            'legacy' => DB::table('group_requests')->where('status', 'pending')->orderByDesc('id')->get()]);
    }
}
