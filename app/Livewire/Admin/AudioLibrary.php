<?php

namespace App\Livewire\Admin;

use App\Models\Reciter;
use App\Services\Settings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** «مكتبة التلاوات» (AUDIO.md §6): reciters, availability, timings, size, source/licence, default, import report. */
#[Layout('layouts.admin', ['title' => 'مكتبة التلاوات'])]
class AudioLibrary extends Component
{
    public ?int $report = null;

    public function mount(): void
    {
        abort_unless(auth()->user()->can('audio.manage'), 403);
    }

    public function makeDefault(int $id, Settings $s): void
    {
        $r = Reciter::findOrFail($id);
        if ($r->ayat_available === 0) {
            return;
        }
        Reciter::query()->update(['is_default' => false]);
        $r->forceFill(['is_default' => true, 'active' => true])->save();
        $s->set('default_reciter', $r->slug);
        activity('audio')->causedBy(auth()->user())->performedOn($r)->log('default reciter');
    }

    public function toggle(int $id): void
    {
        $r = Reciter::findOrFail($id);
        if (! $r->active && $r->ayat_available === 0) {
            return; // still importing
        }
        $r->forceFill(['active' => ! $r->active])->save();
        Cache::forget('audio:available');
    }

    public function render()
    {
        $pending = [];
        foreach (Reciter::DECIDED as $slug => [$name, $style, $folder]) {
            if (! Reciter::where('slug', $slug)->whereNotNull('imported_at')->exists()) {
                $dir = config('khota.audio_src').'/'.$slug;
                $st = trim((string) @file_get_contents("$dir/.status")) ?: 'لسه';
                $pending[] = ['name' => $name, 'status' => ['done' => 'اتنزلت — بيتعمل استيراد', 'downloading' => 'بتتنزل…'][$st] ?? $st, 'folder' => $folder];
            }
        }

        return view('livewire.admin.audio-library', [
            'rows' => Reciter::where('ayat_available', '>', 0)->orderBy('sort')->get(), 'pending' => $pending,
            'show' => $this->report ? Reciter::find($this->report) : null,
            'errors' => DB::table('audio_errors')->where('created_at', '>=', now()->subDays(14))
                ->selectRaw('reciter, surah_no, ayah_no, quality, code, COUNT(*) n, MAX(created_at) last')->groupBy('reciter', 'surah_no', 'ayah_no', 'quality', 'code')
                ->orderByDesc('n')->limit(30)->get(),
        ]);
    }
}
