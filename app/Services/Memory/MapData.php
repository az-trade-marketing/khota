<?php

namespace App\Services\Memory;

use App\Models\Child;
use App\Services\Quran\QuranRepo;

/** Data for the surah map: every surah's segments with strength + category (whole Quran materialised once). */
class MapData
{
    private array $cache = [];

    public function __construct(private SegmentationService $seg, private QuranRepo $quran) {}

    /** @return array<int, array> surah => list of ['id','from','to','wf','wt','s','c','status','last'] */
    public function all(Child $child): array
    {
        if (isset($this->cache[$child->id])) {
            return $this->cache[$child->id];
        }
        $now = now();
        $bySurah = $this->seg->forSurahs($child, range(1, 114));
        $out = [];
        foreach ($bySurah as $surah => $segs) {
            foreach ($segs as $s) {
                $st = Strength::of($s, $now);
                $out[$surah][] = ['id' => $s->id, 'from' => $s->ayah_from, 'to' => $s->ayah_to, 'wf' => $s->word_from, 'wt' => $s->word_to,
                    's' => $st, 'c' => Strength::category($st), 'status' => $s->status, 'last' => $s->last_reviewed_at];
            }
        }

        return $this->cache[$child->id] = $out;
    }

    public function counts(Child $child): array
    {
        $c = ['strong' => 0, 'review' => 0, 'weak' => 0, 'none' => 0];
        foreach ($this->all($child) as $segs) {
            foreach ($segs as $g) {
                $c[$g['c']]++;
            }
        }

        return $c;
    }

    /** Label for a segment / part: «الآيات ١–١٠» or «آية ٢٨٢ — جزء ٢ من ٤ (كلمة ٣٢–٦٤)». */
    public function label(int $surah, array $g, array $segs): string
    {
        if ($g['from'] === $g['to']) {
            $parts = array_values(array_filter($segs, fn ($x) => $x['from'] === $g['from'] && $x['to'] === $g['from']));
            if (count($parts) > 1) {
                $i = array_search($g['id'], array_column($parts, 'id')) + 1;

                return 'آية '.\App\Support\Ar::digits($g['from']).' — جزء '.\App\Support\Ar::digits($i).' من '.\App\Support\Ar::digits(count($parts))
                    .' (كلمة '.\App\Support\Ar::digits($g['wf']).'–'.\App\Support\Ar::digits($g['wt']).')';
            }

            return 'الآية '.\App\Support\Ar::digits($g['from']);
        }

        return 'الآيات '.\App\Support\Ar::digits($g['from']).'–'.\App\Support\Ar::digits($g['to']);
    }
}
