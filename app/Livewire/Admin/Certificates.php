<?php

namespace App\Livewire\Admin;

use App\Models\Child;
use App\Services\Kid\MedalService;
use App\Services\Quran\QuranRepo;
use App\Services\Settings;
use App\Support\Ar;
use App\Support\GroupContext;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * UPDATE-07 W5 «الأوسمة والشهادات»: medal texts + on/off (group manager → his group; platform owner → also «كل المجموعات»),
 * issue a certificate by hand (surah / juz — same design as the automatic ones), recent certificates with revoke.
 */
#[Layout('layouts.admin', ['title' => 'الأوسمة والشهادات'])]
class Certificates extends Component
{
    public string $scope = 'group';   // group | platform (owner)

    public array $m = [];

    public ?int $child = null;

    public string $type = 'juz';

    public int $juz = 30;

    public int $surah = 67;

    public function mount(): void
    {
        abort_unless(auth()->user()->can('certificates.manage'), 403);
        $this->load();
    }

    public function updatedScope(): void
    {
        abort_if($this->scope === 'platform' && ! auth()->user()->isOwner(), 403);
        $this->load();
    }

    private function load(): void
    {
        $cat = $this->scope === 'platform' ? MedalService::catalogue(0) : MedalService::catalogue();
        $this->m = collect($cat)->map(fn ($x) => ['name' => $x['name'], 'desc' => $x['desc'], 'enabled' => (bool) $x['enabled']])->all();
    }

    public function saveMedals(): void
    {
        $u = auth()->user();
        abort_unless($u->can('certificates.manage'), 403);
        abort_if($this->scope === 'platform' && ! $u->isOwner(), 403);
        $this->validate(['m.*.name' => 'required|string|max:40', 'm.*.desc' => 'required|string|max:60']);
        $base = config('medals.list');
        $over = [];
        foreach ($this->m as $k => $x) {
            if (! isset($base[$k])) {
                continue;
            }
            $over[$k] = ['name' => trim($x['name']), 'desc' => trim($x['desc']), 'enabled' => (bool) $x['enabled']];
        }
        GroupContext::run($this->scope === 'platform' ? null : GroupContext::id(), fn () => (new Settings)->set('medal_overrides', $over));
        activity('medals')->causedBy($u)->withProperties(['scope' => $this->scope, 'group' => GroupContext::id(), 'medals' => $over])->log('medals edited');
        $this->dispatch('toast', msg: 'اتحفظت الأوسمة ✓');
    }

    public function issue(QuranRepo $q, MedalService $svc)
    {
        abort_unless(auth()->user()->can('certificates.manage'), 403);
        $c = Child::findOrFail((int) $this->child);
        [$kind, $what, $detail] = $this->type === 'juz'
            ? ['juz', $this->juz === 30 ? 'جزء عمّ كاملًا' : ($this->juz === 29 ? 'جزء تبارك كاملًا' : 'الجزء '.Ar::digits($this->juz).' كاملًا'), ['juz' => $this->juz, 'surahs' => $q->surahsInJuz($this->juz)]]
            : ['surah', 'سورة '.$q->name($this->surah), ['surah' => $this->surah, 'surahs' => [$this->surah]]];
        $id = $svc->issue($c, $kind, $what, $detail, null, auth()->id())
            ?? DB::table('certificates')->where('child_id', $c->id)->where('kind', $kind)->where('achievement', $what)->value('id'); // already issued → print it
        $this->dispatch('toast', msg: 'اتعملت الشهادة ✓');

        return $id ? redirect()->route('app.certificate.pdf', [$c, $id]) : null;
    }

    public function revoke(int $id): void
    {
        abort_unless(auth()->user()->can('certificates.manage'), 403);
        $row = DB::table('certificates')->where('id', $id)->whereIn('child_id', Child::query()->select('children.id'))->first() ?? abort(404);
        DB::table('certificates')->where('id', $row->id)->update(['revoked_at' => now(), 'updated_at' => now()]);
        activity('certificates')->causedBy(auth()->user())->withProperties(['certificate' => $row->id, 'code' => $row->code])->log('certificate revoked');
        $this->dispatch('toast', msg: 'اتلغت الشهادة');
    }

    public function render(QuranRepo $q)
    {
        $kids = Child::query()->select('children.id');

        return view('livewire.admin.certificates', [
            'children' => Child::where('status', 'active')->orderBy('name')->pluck('name', 'id')->all(),
            'surahs' => collect($q->surahs())->map(fn ($s) => $s['name_ar'])->all(),
            'recent' => DB::table('certificates')->join('children', 'children.id', '=', 'certificates.child_id')->whereIn('certificates.child_id', $kids)
                ->orderByDesc('certificates.id')->limit(30)->get(['certificates.*', 'children.name as cname']),
            'cat' => config('medals.list'),
        ]);
    }
}
