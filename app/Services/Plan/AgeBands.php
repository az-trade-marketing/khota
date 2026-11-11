<?php

namespace App\Services\Plan;

use App\Models\Child;
use App\Support\GroupConfig;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class AgeBands
{
    public static function for(Child $c, ?CarbonInterface $at = null): ?object
    {
        $age = $c->ageAt($at ? Carbon::parse($at) : null);
        if ($age === null) {
            return null;
        }

        return GroupConfig::table('age_bands')->where('min_age', '<=', $age)->where(fn ($q) => $q->whereNull('max_age')->orWhere('max_age', '>=', $age))
            ->orderByDesc('min_age')->first() ?? GroupConfig::table('age_bands')->orderBy('min_age')->first();
    }
}
