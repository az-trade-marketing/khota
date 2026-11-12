<?php

namespace App\Livewire\App;

use App\Models\Group;
use App\Services\Individual\IndividualAccount;
use App\Services\Memory\MapData;
use App\Support\Credential;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;

/** UPDATE-03 W4 «حسابي» — the individual learner's own page: progress, garden on/off, groups, export, delete. */
class Me extends Component
{
    public string $link = '';

    public string $password = '';

    public bool $confirmDelete = false;

    public function mount(): void
    {
        abort_unless(IndividualAccount::selfChild(auth()->user()), 404);
    }

    private function self()
    {
        return IndividualAccount::selfChild(auth()->user()) ?? abort(404);
    }

    public function toggleGarden(): void
    {
        $c = $this->self();
        $c->forceFill(['prefs' => array_merge($c->prefs ?? [], ['garden' => ! ($c->prefs['garden'] ?? false)])])->saveQuietly();
    }

    public function join()
    {
        $t = preg_match('#([A-Za-z0-9]{24,48})\s*$#', trim($this->link), $m) ? $m[1] : null;
        if (! $t || ! Group::where('join_token', $t)->where('status', 'active')->exists()) {
            $this->addError('link', 'اللينك ده مش شغال — اطلب من المسؤول لينك جديد.');

            return null;
        }

        return redirect()->route('join.show', $t);
    }

    public function leave(int $groupId, IndividualAccount $acc): void
    {
        $acc->leave(auth()->user(), Group::findOrFail($groupId));
        $this->dispatch('toast', msg: 'خرجت من المجموعة — حفظك كله معاك ✓');
    }

    public function deleteAccount(IndividualAccount $acc)
    {
        $u = auth()->user();
        $ok = collect(Credential::candidates($this->password))->contains(fn ($p) => Hash::check($p, $u->password));
        if (! $ok) {
            $this->addError('password', 'كلمة السر مش صحيحة.');

            return null;
        }
        $acc->delete($u);
        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();

        return redirect()->route('login')->with('status', 'اتمسح حسابك وكل بياناته.');
    }

    public function render(MapData $map)
    {
        $c = $this->self();
        $juz = DB::table('ayat')->join('segments', function ($j) {
            $j->on('segments.surah_no', '=', 'ayat.surah_no')->whereColumn('ayat.ayah_no', '>=', 'segments.ayah_from')->whereColumn('ayat.ayah_no', '<=', 'segments.ayah_to');
        })->where('segments.child_id', $c->id)->where('segments.status', 'memorised')->whereNull('segments.deleted_at')
            ->selectRaw('ayat.juz, COUNT(DISTINCT ayat.id) n')->groupBy('ayat.juz')->pluck('n', 'juz');
        $totals = DB::table('ayat')->selectRaw('juz, COUNT(*) n')->groupBy('juz')->pluck('n', 'juz');
        $groups = Group::whereIn('id', DB::table('child_group')->where('child_id', $c->id)->select('group_id'))->where('type', '!=', 'individual')->get();

        return view('livewire.app.me', [
            'c' => $c, 'counts' => $map->counts($c), 'juz' => $juz, 'totals' => $totals, 'done' => (int) $juz->sum(), 'all' => (int) $totals->sum(),
            'groups' => $groups, 'garden' => (bool) ($c->prefs['garden'] ?? false),
        ])->layout('layouts.app', ['child' => $c, 'title' => 'حسابي', 'tab' => 'me']);
    }
}
