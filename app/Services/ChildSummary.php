<?php

namespace App\Services;

use App\Models\Child;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Small cached facts about a child used by the shell header. */
class ChildSummary
{
    /** Number of surahs whose every segment is memorised. */
    public function memorisedSurahs(Child $child): int
    {
        if (! Schema::hasTable('segments')) {
            return 0;
        }

        return (int) DB::table('segments')->where('child_id', $child->id)->whereNull('deleted_at')
            ->selectRaw('surah_no, SUM(CASE WHEN status = ? THEN 0 ELSE 1 END) AS open_cnt', ['memorised'])
            ->groupBy('surah_no')->get()->where('open_cnt', 0)->count();
    }
}
