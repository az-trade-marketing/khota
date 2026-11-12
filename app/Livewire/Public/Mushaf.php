<?php

namespace App\Livewire\Public;

use App\Http\Controllers\AudioController;
use App\Models\Child;
use App\Services\Quran\MushafData;
use App\Services\Quran\QuranRepo;

/**
 * UPDATE-03 W3 — the Mushaf for everyone, no login: pages, navigation, search, reciters, playback + highlight,
 * «كرّر واحفظ», speed, follow, day/night, lite mode, offline per surah. NO child data, no server writes for guests.
 * Routes: /mushaf, /mushaf/{p}, /mushaf/surah/{n}, /mushaf/juz/{j}.
 */
class Mushaf extends \App\Livewire\App\Mushaf
{
    public function mount(?Child $child = null, $p = null, $n = null, $j = null): void
    {
        $this->spreadPref = false;
        AudioController::countPublic('visit');
        if ($n) {
            $this->surah = max(1, min(114, (int) $n));
            $this->fromLink = true;
        } elseif ($j) {
            $this->page = app(MushafData::class)->juzStartPage(max(1, min(30, (int) $j)));
            $this->fromLink = true;
        } elseif ($p) {
            $this->page = max(1, min(604, (int) $p));
            $this->fromLink = true;
        }
        if ($this->page || $this->surah) {
            $this->fromLink = true;
        }
        parent::mount(null);
        if (! $this->page) {
            $this->page = (int) (app(QuranRepo::class)->surah(1)['page_start'] ?? 1);
        }
    }

    protected function isPublic(): bool
    {
        return true;
    }

    protected function layoutName(): string
    {
        return 'layouts.public';
    }
}
