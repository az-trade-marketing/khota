<?php

namespace App\Livewire\Admin;

use App\Models\Child;
use App\Models\Halaqa;
use App\Models\User;
use App\Services\ChildDataService;
use App\Services\PeopleService;
use App\Services\PinService;
use App\Support\Ar;
use App\Support\Form;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin', ['title' => 'بيانات الطفل'])]
class ChildShow extends Component
{
    public Child $child;

    public array $f = [];

    public array $g = ['mode' => 'existing', 'user_id' => null, 'name' => '', 'mobile' => '', 'relation' => 'father', 'family_teacher' => false];

    public ?string $newPin = null;

    public bool $showDelete = false;

    public string $confirmCode = '';

    public bool $showInvite = false;

    public array $inviteResult = [];

    public function mount(Child $child): void
    {
        abort_unless(auth()->user()->can('children.view_all'), 403);
        $this->child = $child;
        $this->g['family_teacher'] = (bool) app(\App\Services\Settings::class)->get('guardian_teacher_default', false); // UPDATE-07 W0
        $this->fill_();
    }

    private function fill_(): void
    {
        $c = $this->child;
        $this->f = ['name' => $c->name, 'birth_date' => $c->birth_date?->toDateString(), 'gender' => $c->gender, 'halaqa_id' => $c->halaqa_id,
            'joined_at' => $c->joined_at?->toDateString(), 'status' => $c->status, 'notes' => $c->notes,
            'plan_direction' => $c->plan_direction ?? '', 'far_review_daily' => $c->far_review_daily];
    }

    private function can(): void
    {
        abort_unless(auth()->user()->can('children.manage'), 403);
    }

    public function save(): void
    {
        $this->can();
        $d = Form::normalize($this->f, [], ['name', 'birth_date', 'joined_at', 'notes', 'plan_direction']);
        $this->f = $d;
        $this->validate([
            'f.name' => 'required|string|max:80', 'f.birth_date' => 'nullable|date|before:today', 'f.gender' => 'required|in:boy,girl',
            'f.halaqa_id' => 'nullable|integer|exists:halaqat,id', 'f.joined_at' => 'nullable|date', 'f.status' => 'required|in:active,paused,left',
            'f.notes' => 'nullable|string|max:2000', 'f.plan_direction' => 'nullable|in:backward,forward', 'f.far_review_daily' => 'nullable|integer|min:0|max:30',
        ], [], ['f.name' => 'الاسم']);
        $old = $this->child->halaqa_id;
        $this->child->update(['plan_direction' => $d['plan_direction'] ?: null] + collect($d)->except('plan_direction')->all());
        if ($old !== $this->child->halaqa_id) {
            activity('children')->causedBy(auth()->user())->performedOn($this->child)
                ->withProperties(['from' => $old, 'to' => $this->child->halaqa_id])->log('moved halaqa');
        }
        $this->dispatch('toast', msg: 'اتحفظ ✓');
    }

    public function addGuardian(PeopleService $people): void
    {
        abort_unless(auth()->user()->can('guardians.manage'), 403);
        $g = Form::normalize($this->g, ['family_teacher'], ['mobile', 'name']);
        if ($g['mode'] === 'existing') {
            $this->validate(['g.user_id' => 'required|integer|exists:users,id'], [], ['g.user_id' => 'ولي الأمر']);
            $user = User::findOrFail($g['user_id']);
            $user->assignRole('parent');
        } else {
            $this->validate(['g.name' => 'required|string|max:80', 'g.mobile' => 'required|string'], [], ['g.name' => 'الاسم', 'g.mobile' => 'الموبايل']);
            try {
                $r = $people->createWithInvite($g['name'], $g['mobile'], 'parent', auth()->user());
            } catch (ValidationException $e) {
                $this->addError('g.mobile', collect($e->errors())->flatten()->first());

                return;
            }
            $user = $r['user'];
            $this->inviteResult = ['name' => $user->name, 'url' => $r['invite']['url'], 'wa' => $r['invite']['wa'], 'existing' => ! $r['created']];
            $this->showInvite = true;
        }
        $isFirst = $this->child->guardians()->count() === 0;
        $this->child->guardians()->syncWithoutDetaching([$user->id => ['relation' => $g['relation'], 'family_teacher' => (bool) $g['family_teacher'], 'is_primary' => $isFirst]]);
        activity('guardians')->causedBy(auth()->user())->performedOn($this->child)->withProperties(['user_id' => $user->id, 'family_teacher' => (bool) $g['family_teacher']])->log('guardian linked');
        $this->g = ['mode' => 'existing', 'user_id' => null, 'name' => '', 'mobile' => '', 'relation' => 'father', 'family_teacher' => (bool) app(\App\Services\Settings::class)->get('guardian_teacher_default', false)];
        $this->child->refresh();
    }

    public function toggleFamilyTeacher(int $userId): void
    {
        abort_unless(auth()->user()->can('guardians.manage'), 403);
        $cur = (bool) $this->child->guardians()->where('users.id', $userId)->first()?->pivot->family_teacher;
        $this->child->guardians()->updateExistingPivot($userId, ['family_teacher' => ! $cur]);
        activity('guardians')->causedBy(auth()->user())->performedOn($this->child)->withProperties(['user_id' => $userId, 'family_teacher' => ! $cur])->log('family teacher changed');
        $this->child->refresh();
    }

    public function unlink(int $userId): void
    {
        abort_unless(auth()->user()->can('guardians.manage'), 403);
        $this->child->guardians()->detach($userId);
        activity('guardians')->causedBy(auth()->user())->performedOn($this->child)->withProperties(['user_id' => $userId])->log('guardian unlinked');
        $this->child->refresh();
    }

    public function makePin(): void
    {
        $this->can();
        $pin = PinService::generate();
        $this->child->forceFill(['child_pin_hash' => Hash::make($pin)])->save();
        activity('children')->causedBy(auth()->user())->performedOn($this->child)->log('child pin set');
        $this->newPin = $pin;
    }

    public function clearPin(): void
    {
        $this->can();
        $this->child->forceFill(['child_pin_hash' => null])->save();
        $this->newPin = null;
    }

    public function purge(ChildDataService $svc)
    {
        abort_unless(auth()->user()->can('children.data_export'), 403);
        if (strtoupper(trim($this->confirmCode)) !== $this->child->code) {
            $this->addError('confirmCode', 'اكتب كود الطفل بالظبط للتأكيد.');

            return null;
        }
        $svc->purge($this->child, auth()->id());

        return redirect()->route('admin.children')->with('status', 'اتمسحت بيانات الطفل نهائيًا.');
    }

    public function render()
    {
        return view('livewire.admin.child-show', [
            'halaqat' => Halaqa::orderBy('name')->pluck('name', 'id')->all(),
            'parents' => User::role('parent')->orderBy('name')->get(['id', 'name', 'mobile'])->mapWithKeys(fn ($u) => [$u->id => $u->name.' · '.Ar::digits($u->mobile)])->all(),
            'guardians' => $this->child->guardians()->get(),
        ]);
    }
}
