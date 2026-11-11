<?php

namespace App\Livewire\Admin;

use App\Models\Child;
use App\Services\Quran\QuranRepo;
use App\Services\Settings;
use App\Support\Ar;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Certificates (surah / juz completed): admin-designed title text + dar logo. */
#[Layout('layouts.admin', ['title' => 'الشهادات'])]
class Certificates extends Component
{
    public ?int $child = null;

    public string $type = 'juz';

    public int $juz = 30;

    public int $surah = 67;

    public string $title = '';

    public function mount(Settings $s): void
    {
        abort_unless(auth()->user()->can('certificates.manage'), 403);
        $this->title = (string) $s->get('certificate_title', 'شهادة تقدير');
    }

    public function saveTitle(Settings $s): void
    {
        $this->validate(['title' => 'required|string|max:60']);
        $s->set('certificate_title', $this->title);
        $this->dispatch('toast', msg: 'اتحفظ العنوان ✓');
    }

    /** Children who completed a whole surah / juz (every segment memorised) — suggestions. */
    private function completions(): array
    {
        $rows = DB::table('segments')->whereNull('deleted_at')->selectRaw('child_id, surah_no, SUM(CASE WHEN status = ? THEN 0 ELSE 1 END) open_cnt', ['memorised'])
            ->groupBy('child_id', 'surah_no')->get()->where('open_cnt', 0);
        $out = [];
        foreach ($rows->groupBy('child_id') as $cid => $list) {
            $out[$cid] = $list->pluck('surah_no')->map(fn ($v) => (int) $v)->all();
        }

        return $out;
    }

    public function render(QuranRepo $q)
    {
        $comp = $this->completions();
        $names = Child::whereIn('id', array_keys($comp))->pluck('name', 'id');
        $juz30 = $q->surahsInJuz(30);
        $sugg = collect($comp)->map(fn ($s, $cid) => ['id' => $cid, 'name' => $names[$cid] ?? '', 'count' => count($s), 'juz30' => ! array_diff($juz30, $s)])
            ->sortByDesc('count')->take(12)->values();
        $what = $this->type === 'juz' ? 'الجزء '.Ar::digits($this->juz) : 'سورة '.$q->name($this->surah);

        return view('livewire.admin.certificates', [
            'children' => Child::where('status', 'active')->orderBy('name')->pluck('name', 'id')->all(),
            'surahs' => collect($q->surahs())->map(fn ($s) => $s['name_ar'])->all(), 'sugg' => $sugg, 'what' => $what,
        ]);
    }
}
