<?php

namespace App\Livewire\Parent;

use App\Models\Child;
use App\Models\Consent;
use App\Policies\ChildPolicy;
use App\Services\PinService;
use App\Services\Settings;
use App\Support\Ar;
use App\Support\GroupContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;

/**
 * UPDATE-02 W1 «+ أضف طفل» (member = guardian + family teacher of the children they add).
 * Steps: form → code + PIN (shown once, «ابعت للطفل على واتساب») → «حافظ إيه قبل كده؟» → «حدد هدف» → plan.
 */
class AddChild extends Component
{
    public string $step = 'form';

    public string $name = '';

    public string $ageMode = 'age'; // age|birth

    public $age = null;

    public ?string $birth_date = null;

    public string $gender = 'boy';

    public string $relation = 'father';

    public bool $agree = false;

    public ?int $childId = null;

    public ?string $pin = null;

    public const RELATIONS = ['father' => 'أب', 'mother' => 'أم', 'guardian' => 'ولي أمر'];

    public function mount(): void
    {
        abort_unless(ChildPolicy::canAddChildren(auth()->user()), 403);
    }

    public function save(Settings $settings): void
    {
        $this->age = $this->age === '' || $this->age === null ? null : (int) Ar::toWestern((string) $this->age);
        $this->name = trim(preg_replace('/\s+/u', ' ', $this->name));
        $this->validate([
            'name' => 'required|string|min:2|max:80',
            'ageMode' => 'in:age,birth',
            'age' => $this->ageMode === 'age' ? 'required|integer|min:3|max:30' : 'nullable',
            'birth_date' => $this->ageMode === 'birth' ? 'required|date|before:today|after:'.now()->subYears(31)->toDateString() : 'nullable',
            'gender' => 'in:boy,girl',
            'relation' => 'in:father,mother,guardian',
            'agree' => 'accepted',
        ], ['agree.accepted' => 'لازم توافق على سياسة الخصوصية الأول.', 'age.required' => 'اكتب السن.', 'birth_date.required' => 'اختار تاريخ الميلاد.'],
            ['name' => 'اسم الطفل', 'age' => 'السن', 'birth_date' => 'تاريخ الميلاد']);
        $u = auth()->user();
        abort_unless(ChildPolicy::canAddChildren($u), 403);
        $approx = $this->ageMode === 'age';
        // age → approximate birth date: the middle of that year of age
        $birth = $approx ? now()->subYears((int) $this->age)->subMonths(6)->startOfDay() : Carbon::parse($this->birth_date);
        $pin = PinService::generate();
        $child = DB::transaction(function () use ($u, $birth, $approx, $pin, $settings) {
            // UPDATE-02 W2: the child joins the ACTIVE group, in the adder's own sub-group (managers: no sub-group yet)
            $sub = ChildPolicy::responsibleHalaqaIds($u)[0] ?? null;
            $group = GroupContext::group();
            $c = Child::create([
                'name' => $this->name, 'birth_date' => $birth->toDateString(), 'gender' => $this->gender, 'halaqa_id' => $sub,
                'joined_at' => now()->toDateString(), 'status' => 'active', 'child_pin_hash' => Hash::make($pin),
                'prefs' => ['birth_approx' => $approx, 'added_by' => $u->id],
            ]);
            if ($group?->protected) {
                $c->forceFill(['protected' => true, 'onboard_group' => $group->name])->save();
            }
            DB::table('guardians')->insert(['user_id' => $u->id, 'child_id' => $c->id, 'relation' => $this->relation, 'is_primary' => true,
                'family_teacher' => true, 'created_at' => now(), 'updated_at' => now()]);
            Consent::firstOrCreate(['user_id' => $u->id, 'child_id' => $c->id, 'policy_version' => (string) $settings->get('policy_version')],
                ['accepted_at' => now(), 'ip' => request()->ip()]);
            activity('children')->causedBy($u)->performedOn($c)->withProperties(['by_member' => true, 'birth_approx' => $approx])->log('child added by guardian');

            return $c;
        });
        $this->childId = $child->id;
        $this->pin = $pin;
        $this->step = 'pin';
    }

    public function render()
    {
        $child = $this->childId ? Child::find($this->childId) : null;

        return view('livewire.parent.add-child', ['child' => $child])->layout('layouts.app', ['title' => 'أضف طفل']);
    }
}
