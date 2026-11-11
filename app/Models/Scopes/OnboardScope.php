<?php

namespace App\Models\Scopes;

use App\Support\Viewer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * UPDATE-02 W1 isolation (until W2 groups): rows with an `onboard_group` are visible only to the platform owner and to
 * users of the SAME onboard group; everyone else (demo Dar incl. its admin) sees only rows without one.
 */
class OnboardScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $u = Viewer::user();
        if (! $u || $u->hasRole('owner')) {
            return;
        }
        $col = $model->qualifyColumn('onboard_group');
        $u->onboard_group ? $builder->where($col, $u->onboard_group) : $builder->whereNull($col);
    }
}
