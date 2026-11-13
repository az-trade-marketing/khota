<?php

namespace App\Livewire\Owner;

use App\Livewire\Concerns\WithListing;
use App\Models\Child;
use App\Support\Ar;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * UPDATE-07 W0 «كل الأطفال» (platform owner): every learner across groups with guardian(s), teacher(s), group(s) and
 * sub-group; move to another sub-group / group, list in one more group, take out of a group (history always kept).
 */
#[Layout('layouts.admin', ['title' => 'كل الأطفال'])]
class Children extends Component
{
    use WithListing;

    #[Url(except: 0)]
    public int $group = 0;

    public ?int $open = null;

    public int $toGroup = 0;

    public int $toSub = 0;

    public function mount(): void
    {
        abort_unless(auth()->user()->isOwner(), 403);
    }

    public function updatedGroup(): void
    {
        $this->resetPage();
    }

    public function toggle(int $id): void
    {
        $this->open = $this->open === $id ? null : $id;
        $this->toGroup = 0;
        $this->toSub = 0;
    }

    private function child(int $id): Child
    {
        abort_unless(auth()->user()->isOwner(), 403);

        return Child::withoutGlobalScopes()->findOrFail($id);
    }

    /** move the child's row in group $from to sub-group / group ($toGroup, $toSub) */
    public function move(int $id, int $from): void
    {
        $c = $this->child($id);
        $to = $this->toGroup ?: $from;
        abort_unless(DB::table('groups')->where('id', $to)->where('type', '!=', 'individual')->exists(), 422);
        $sub = $this->toSub ?: null;
        abort_if($sub && ! DB::table('halaqat')->where('id', $sub)->where('group_id', $to)->whereNull('deleted_at')->exists(), 422);
        $row = DB::table('child_group')->where('child_id', $c->id)->where('group_id', $from)->first() ?? abort(404);
        if ($to !== $from && DB::table('child_group')->where('child_id', $c->id)->where('group_id', $to)->exists()) {
            DB::table('child_group')->where('child_id', $c->id)->where('group_id', $to)->update(['halaqa_id' => $sub, 'updated_at' => now()]);
            DB::table('child_group')->where('id', $row->id)->delete();
        } else {
            DB::table('child_group')->where('id', $row->id)->update(['group_id' => $to, 'halaqa_id' => $sub, 'updated_at' => now()]);
        }
        if ($to === $from && $c->halaqa_id !== $sub) {
            $c->forceFill(['halaqa_id' => $sub])->saveQuietly();
        }
        activity('owner')->causedBy(auth()->user())->performedOn($c)->withProperties(['from_group' => $from, 'to_group' => $to, 'sub' => $sub])->log('child moved');
        $this->dispatch('toast', msg: 'اتنقل ✓ — حفظه كله معاه');
        $this->open = null;
    }

    public function link(int $id): void
    {
        $c = $this->child($id);
        abort_unless($this->toGroup && DB::table('groups')->where('id', $this->toGroup)->where('type', '!=', 'individual')->exists(), 422);
        DB::table('child_group')->insertOrIgnore(['child_id' => $c->id, 'group_id' => $this->toGroup, 'halaqa_id' => $this->toSub ?: null,
            'joined_at' => now()->toDateString(), 'created_at' => now(), 'updated_at' => now()]);
        activity('owner')->causedBy(auth()->user())->performedOn($c)->withProperties(['group' => $this->toGroup])->log('child listed in another group');
        $this->dispatch('toast', msg: 'بقى ظاهر في المجموعة دي كمان ✓');
        $this->open = null;
    }

    public function unlink(int $id, int $group): void
    {
        $c = $this->child($id);
        abort_if(DB::table('child_group')->where('child_id', $c->id)->count() <= 1, 422, 'ده آخر مكان للطفل — انقله بدل ما تشيله.');
        DB::table('child_group')->where('child_id', $c->id)->where('group_id', $group)->delete();
        activity('owner')->causedBy(auth()->user())->performedOn($c)->withProperties(['group' => $group])->log('child taken out of a group');
        $this->dispatch('toast', msg: 'اتشال من المجموعة دي ✓ (السجل محفوظ)');
    }

    public function render()
    {
        $q = Child::withoutGlobalScopes()->whereNull('children.deleted_at')->select('children.*');
        if (trim($this->search) !== '') {
            $s = Ar::toWestern(trim($this->search));
            $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('code', 'like', "%$s%"));
        }
        if ($this->group) {
            $q->whereIn('children.id', DB::table('child_group')->where('group_id', $this->group)->select('child_id'));
        }
        $rows = $this->applySort($q, ['name', 'code', 'created_at'], 'name')->paginate(25);
        $ids = $rows->pluck('id')->push(0);
        $places = DB::table('child_group')->join('groups', 'groups.id', '=', 'child_group.group_id')->leftJoin('halaqat', 'halaqat.id', '=', 'child_group.halaqa_id')
            ->whereIn('child_group.child_id', $ids)->get(['child_group.child_id', 'child_group.group_id', 'groups.name as gname', 'groups.type as gtype', 'halaqat.name as hname', 'halaqat.teacher_id'])->groupBy('child_id');
        $guardians = DB::table('guardians')->join('users', 'users.id', '=', 'guardians.user_id')->whereIn('guardians.child_id', $ids)
            ->get(['guardians.child_id', 'users.id', 'users.name', 'guardians.family_teacher'])->groupBy('child_id');
        $teachers = DB::table('users')->whereIn('id', $places->flatten()->pluck('teacher_id')->filter()->unique()->push(0))->pluck('name', 'id');

        return view('livewire.owner.children', [
            'rows' => $rows, 'places' => $places, 'guardians' => $guardians, 'teachers' => $teachers,
            'groups' => DB::table('groups')->where('type', '!=', 'individual')->where('status', 'active')->orderBy('name')->get(['id', 'name']),
            'subs' => $this->toGroup ? DB::table('halaqat')->where('group_id', $this->toGroup)->whereNull('deleted_at')->orderBy('name')->get(['id', 'name']) : collect(),
        ]);
    }
}
