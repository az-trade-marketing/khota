<?php

namespace App\Models;

use App\Services\Memory\Strength;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Segment extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = ['memorised_at' => 'datetime', 'last_reviewed_at' => 'datetime', 'stability_days' => 'float', 'last_quality' => 'float'];

    public function strength(?\Carbon\CarbonInterface $now = null): ?float
    {
        return Strength::of($this, $now ?? now());
    }

    public function category(?\Carbon\CarbonInterface $now = null): string
    {
        return Strength::category($this->strength($now));
    }

    public function isSplitPart(): bool
    {
        return $this->ayah_from === $this->ayah_to && ($this->word_from > 1 || $this->word_to < app(\App\Services\Quran\QuranRepo::class)->wordCount($this->surah_no, $this->ayah_to));
    }

    public function contains(int $ayah, ?int $word = null): bool
    {
        $w = $word ?? ($ayah === $this->ayah_from ? $this->word_from : 1);
        $p = [$ayah, $w];

        return $p >= [$this->ayah_from, $this->word_from] && $p <= [$this->ayah_to, $this->word_to];
    }
}
